// cspell:ignore vitest
// Pins the column roles field's change handling: which roles it stores, that choosing a column's
// default or Reset removes its key, the notices, and the labels a screen reader reads.
import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import FilteredListColumnsFieldtype from './FilteredListColumnsFieldtype.vue';

const roles = [
    { value: 'name', label: 'Name' },
    { value: 'group', label: 'Group' },
    { value: 'filter', label: 'Filter' },
    { value: 'fact', label: 'Fact' },
    { value: 'hidden', label: 'Do not use' },
];

const columns = [
    { key: 'programname', label: 'Program Name', role: 'name' },
    { key: 'college', label: 'College', role: 'group' },
    { key: 'location', label: 'Location', role: 'fact' },
];

/** A translator that fills `:placeholders`, as Statamic's does. */
function translate(text, replacements = {}) {
    return Object.entries(replacements).reduce((out, [key, value]) => out.replace(`:${key}`, value), text);
}

/**
 * Mount the field inside a page builder set, with the sibling `table` field's value in the publish
 * values the mixin's `publishContainer` exposes in the Control Panel; the harness's mixin has none.
 */
function mountWithValues(options = {}) {
    const values = { page_builder: [{ table: options.tableValue ?? ['table-entry-1'], column_roles: options.value ?? null }] };
    const get = vi.fn(() => (options.reply instanceof Error ? Promise.reject(options.reply) : Promise.resolve(options.reply ?? { data: { columns } })));
    const wrapper = mount(
        { ...FilteredListColumnsFieldtype, computed: { ...FilteredListColumnsFieldtype.computed, publishContainer: () => ({ values }) } },
        {
            props: {
                handle: 'column_roles',
                fieldPathPrefix: 'page_builder.0.column_roles',
                value: options.value ?? null,
                readOnly: options.readOnly ?? false,
                meta: { url: '/cp/filtered-list/tables/__entry__/columns', roles, tableField: 'table' },
            },
            global: { config: { globalProperties: { $axios: { get }, __: translate } } },
        },
    );
    return { wrapper, get, values };
}

/** The value of the last `update()` call. */
function lastUpdate(wrapper) {
    const updates = wrapper.emitted('update:value') ?? [];
    return updates.at(-1)?.[0];
}

describe('FilteredListColumnsFieldtype', () => {
    it('lists the chosen table columns with their default roles, before the entry is saved', async () => {
        const { wrapper, get } = mountWithValues();
        await flushPromises();

        expect(get).toHaveBeenCalledWith('/cp/filtered-list/tables/table-entry-1/columns');
        const rows = wrapper.findAll('tbody tr');
        expect(rows.map((row) => row.attributes('data-column'))).toEqual(['programname', 'college', 'location']);
        expect(rows.map((row) => row.find('select').element.value)).toEqual(['name', 'group', 'fact']);
        expect(wrapper.find('select').findAll('option').map((option) => option.text())).toEqual(roles.map((role) => role.label));
        expect(wrapper.emitted('update:value')).toBeUndefined();
    });

    it('stores only the changed column, keyed by its normalized header', async () => {
        const { wrapper } = mountWithValues();
        await flushPromises();

        await wrapper.find('[data-column="location"] select').setValue('filter');

        expect(lastUpdate(wrapper)).toEqual({ location: 'filter' });
    });

    it('keeps other stored roles when one more column changes', async () => {
        const { wrapper } = mountWithValues({ value: { location: 'filter' } });
        await flushPromises();

        await wrapper.find('[data-column="college"] select').setValue('hidden');

        expect(lastUpdate(wrapper)).toEqual({ location: 'filter', college: 'hidden' });
    });

    it('removes the key when a column goes back to its default role', async () => {
        const { wrapper } = mountWithValues({ value: { location: 'filter', college: 'hidden' } });
        await flushPromises();

        await wrapper.find('[data-column="location"] select').setValue('fact');

        expect(lastUpdate(wrapper)).toEqual({ college: 'hidden' });
    });

    it('removes the key when Reset is pressed, and offers Reset only on a changed column', async () => {
        const { wrapper } = mountWithValues({ value: { location: 'filter' } });
        await flushPromises();

        expect(wrapper.find('[data-column="college"] button').exists()).toBe(false);
        const reset = wrapper.find('[data-column="location"] button');
        expect(reset.attributes('type')).toBe('button');
        expect(reset.attributes('aria-label')).toBe('Reset Location to its suggested role');

        await reset.trigger('click');

        expect(lastUpdate(wrapper)).toEqual({});
    });

    it('shows a stored role over the default, and names the default for a screen reader', async () => {
        const { wrapper } = mountWithValues({ value: { location: 'filter' } });
        await flushPromises();

        const select = wrapper.find('[data-column="location"] select');
        expect(select.element.value).toBe('filter');
        const describedBy = select.attributes('aria-describedby');
        expect(wrapper.find(`#${describedBy}`).text()).toBe('Suggested: Fact');
        expect(wrapper.find('[data-column="college"] select').attributes('aria-describedby')).toBeUndefined();
    });

    it('labels each select with its column header', async () => {
        const { wrapper } = mountWithValues();
        await flushPromises();

        for (const row of wrapper.findAll('tbody tr')) {
            const select = row.find('select');
            const label = row.find('label');
            expect(label.attributes('for')).toBe(select.attributes('id'));
            expect(select.attributes('id')).toBeTruthy();
        }
        expect(wrapper.find('[data-column="college"] label').text()).toBe('College');
    });

    it('treats a stored empty list as no changes', async () => {
        const { wrapper } = mountWithValues({ value: [] });
        await flushPromises();

        expect(wrapper.find('[data-column="location"] select').element.value).toBe('fact');
        await wrapper.find('[data-column="location"] select').setValue('filter');
        expect(lastUpdate(wrapper)).toEqual({ location: 'filter' });
    });

    it('asks for a table and fetches nothing when none is chosen', async () => {
        const { wrapper, get } = mountWithValues({ tableValue: [] });
        await flushPromises();

        expect(get).not.toHaveBeenCalled();
        expect(wrapper.text()).toContain('Choose a table to list its columns.');
        expect(wrapper.find('table').exists()).toBe(false);
    });

    it('warns when the table has no header row', async () => {
        const { wrapper } = mountWithValues({ reply: { data: { columns: [] } } });
        await flushPromises();

        expect(wrapper.find('[role="alert"]').text()).toBe('The table has no header row, so the block has no columns to read.');
    });

    it('warns when no column holds the Name role, including after an editor moves it', async () => {
        const { wrapper } = mountWithValues({ value: { programname: 'fact' } });
        await flushPromises();

        expect(wrapper.find('[role="alert"]').text()).toContain('No column holds the Name role');
        await wrapper.setProps({ value: {} });
        expect(wrapper.find('[role="alert"]').exists()).toBe(false);
    });

    it('names a refused request and a missing table', async () => {
        const forbidden = Object.assign(new Error('403'), { response: { status: 403 } });
        const { wrapper } = mountWithValues({ reply: forbidden });
        await flushPromises();
        expect(wrapper.find('[role="alert"]').text()).toContain('You cannot edit the chosen table');

        const missing = Object.assign(new Error('404'), { response: { status: 404 } });
        const second = mountWithValues({ reply: missing });
        await flushPromises();
        expect(second.wrapper.find('[role="alert"]').text()).toContain('The chosen table was not found');
    });

    it('disables the selects and Reset when the field is read only', async () => {
        const { wrapper } = mountWithValues({ value: { location: 'filter' }, readOnly: true });
        await flushPromises();

        expect(wrapper.find('[data-column="location"] select').attributes('disabled')).toBeDefined();
        expect(wrapper.find('[data-column="location"] button').attributes('disabled')).toBeDefined();
    });
});

// cspell:ignore programname describedby
