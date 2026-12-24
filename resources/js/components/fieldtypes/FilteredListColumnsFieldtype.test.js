// cspell:ignore vitest
// Pins the column roles field's change handling: which roles it stores, that a choice the column
// would take anyway is not stored and Reset removes one, the roles it shows once single roles are
// shared out, the notices, and the labels a screen reader reads.
import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { nextTick, reactive } from 'vue';
import FilteredListColumnsFieldtype from './FilteredListColumnsFieldtype.vue';

const roles = [
    { value: 'name', label: 'Name' },
    { value: 'group', label: 'Group' },
    { value: 'filter', label: 'Filter' },
    { value: 'fact', label: 'Fact' },
    { value: 'hidden', label: 'Do not use' },
];

const singleRoles = ['name', 'group'];

const columns = [
    { key: 'programname', label: 'Program Name', suggested: 'name' },
    { key: 'college', label: 'College', suggested: 'group' },
    { key: 'location', label: 'Location', suggested: 'fact' },
];

/** A translator that fills `:placeholders`, as Statamic's does. */
function translate(text, replacements = {}) {
    return Object.entries(replacements).reduce((out, [key, value]) => out.replace(`:${key}`, value), text);
}

/**
 * Mount the field the way Statamic does inside a page builder set: `fieldPathPrefix` is the set's
 * path, and the sibling `table` field's value sits in the publish values the mixin's
 * `publishContainer` exposes in the Control Panel (the harness's mixin has none).
 */
function mountField(options = {}) {
    const prefix = 'fieldPathPrefix' in options ? options.fieldPathPrefix : 'page_builder.0';
    const values = options.values ?? { page_builder: [{ table: options.tableValue ?? ['table-entry-1'] }] };
    const get = options.get ?? vi.fn(() => (options.reply instanceof Error ? Promise.reject(options.reply) : Promise.resolve(options.reply ?? { data: { columns } })));
    const state = reactive({ values });
    const wrapper = mount(
        { ...FilteredListColumnsFieldtype, computed: { ...FilteredListColumnsFieldtype.computed, publishContainer: () => state } },
        {
            props: {
                handle: 'column_roles',
                fieldPathPrefix: prefix,
                value: options.value ?? null,
                readOnly: options.readOnly ?? false,
                meta: { url: '/cp/filtered-list/tables/__entry__/columns', roles, singleRoles, tableField: 'table' },
            },
            global: { config: { globalProperties: { $axios: { get }, __: translate } } },
        },
    );
    return { wrapper, get, state };
}

/** The value of the last `update()` call. */
function lastUpdate(wrapper) {
    return (wrapper.emitted('update:value') ?? []).at(-1)?.[0];
}

/** Each listed column's key and the role its select shows. */
function shown(wrapper) {
    return Object.fromEntries(wrapper.findAll('tbody tr').map((row) => [row.attributes('data-column'), row.find('select').element.value]));
}

describe('FilteredListColumnsFieldtype', () => {
    it('lists the columns of the table chosen in the same set, with their suggested roles, before the entry is saved', async () => {
        const { wrapper, get } = mountField();
        await flushPromises();

        expect(get).toHaveBeenCalledWith('/cp/filtered-list/tables/table-entry-1/columns');
        expect(shown(wrapper)).toEqual({ programname: 'name', college: 'group', location: 'fact' });
        expect(wrapper.find('select').findAll('option').map((option) => option.text())).toEqual(roles.map((role) => role.label));
        expect(wrapper.emitted('update:value')).toBeUndefined();
    });

    it('reads the sibling table of a top-level field, which has no path prefix', async () => {
        const { get } = mountField({ fieldPathPrefix: undefined, values: { table: ['top-level-table'] } });
        await flushPromises();

        expect(get).toHaveBeenCalledWith('/cp/filtered-list/tables/top-level-table/columns');
    });

    it('reads the table of its own set, not another set', async () => {
        const { get } = mountField({ fieldPathPrefix: 'page_builder.1', values: { page_builder: [{ table: ['first'] }, { table: ['second'] }] } });
        await flushPromises();

        expect(get).toHaveBeenCalledWith('/cp/filtered-list/tables/second/columns');
    });

    it('encodes the entry id into the route', async () => {
        const { get } = mountField({ tableValue: ['a/b c'] });
        await flushPromises();

        expect(get).toHaveBeenCalledWith('/cp/filtered-list/tables/a%2Fb%20c/columns');
    });

    it('stores only the changed column, keyed by its normalized header', async () => {
        const { wrapper } = mountField();
        await flushPromises();

        await wrapper.find('[data-column="location"] select').setValue('filter');

        expect(lastUpdate(wrapper)).toEqual({ location: 'filter' });
    });

    it('keeps other stored roles when one more column changes', async () => {
        const { wrapper } = mountField({ value: { location: 'filter' } });
        await flushPromises();

        await wrapper.find('[data-column="college"] select').setValue('hidden');

        expect(lastUpdate(wrapper)).toEqual({ location: 'filter', college: 'hidden' });
    });

    it('removes the key when a column goes back to its suggested role', async () => {
        const { wrapper } = mountField({ value: { location: 'filter', college: 'hidden' } });
        await flushPromises();

        await wrapper.find('[data-column="location"] select').setValue('fact');

        expect(lastUpdate(wrapper)).toEqual({ college: 'hidden' });
    });

    it('removes the key when Reset is pressed, and offers Reset only where a choice is stored', async () => {
        const { wrapper } = mountField({ value: { location: 'filter' } });
        await flushPromises();

        expect(wrapper.find('[data-column="college"] button').exists()).toBe(false);
        const reset = wrapper.find('[data-column="location"] button');
        expect(reset.attributes('type')).toBe('button');
        expect(reset.attributes('aria-label')).toBe('Reset Location to its suggested role');

        await reset.trigger('click');

        expect(lastUpdate(wrapper)).toEqual({});
    });

    it('shows a stored role over the suggestion, and names the suggestion for a screen reader', async () => {
        const { wrapper } = mountField({ value: { location: 'filter' } });
        await flushPromises();

        const select = wrapper.find('[data-column="location"] select');
        expect(select.element.value).toBe('filter');
        expect(wrapper.find(`#${select.attributes('aria-describedby')}`).text()).toBe('Suggested: Fact');
        expect(wrapper.find('[data-column="college"] select').attributes('aria-describedby')).toBeUndefined();
    });

    it('adds no note for a stored role the column would take anyway', async () => {
        const { wrapper } = mountField({ value: { location: 'fact' } });
        await flushPromises();

        expect(wrapper.find('[data-column="location"] select').attributes('aria-describedby')).toBeUndefined();
        expect(wrapper.find('[data-column="location"] .filtered-list-columns__note').exists()).toBe(false);
    });

    describe('with two columns suggesting the name', () => {
        const twoNames = { data: { columns: [
            { key: 'programname', label: 'Program Name', suggested: 'name' },
            { key: 'title', label: 'Title', suggested: 'name' },
            { key: 'college', label: 'College', suggested: 'group' },
        ] } };

        it('shows the second as a fact, and says why', async () => {
            const { wrapper } = mountField({ reply: twoNames });
            await flushPromises();

            expect(shown(wrapper)).toEqual({ programname: 'name', title: 'fact', college: 'group' });
            const select = wrapper.find('[data-column="title"] select');
            expect(wrapper.find(`#${select.attributes('aria-describedby')}`).text()).toBe('Another column holds the Name role.');
        });

        it('passes the name on when the first column is given another role, with no notice', async () => {
            const { wrapper } = mountField({ reply: twoNames, value: { programname: 'fact' } });
            await flushPromises();

            expect(shown(wrapper)).toEqual({ programname: 'fact', title: 'name', college: 'group' });
            expect(wrapper.find('[role="alert"]').exists()).toBe(false);
        });

        it('stores a role the column only holds by losing the name, once the name is free', async () => {
            const { wrapper } = mountField({ reply: twoNames, value: { programname: 'fact' } });
            await flushPromises();

            await wrapper.find('[data-column="title"] select').setValue('fact');

            expect(lastUpdate(wrapper)).toEqual({ programname: 'fact', title: 'fact' });
        });

        it('does not store the fact a column already shows because another holds the name', async () => {
            const { wrapper } = mountField({ reply: twoNames });
            await flushPromises();

            await wrapper.find('[data-column="title"] select').setValue('fact');

            expect(lastUpdate(wrapper)).toEqual({});
        });

        it('lets a chosen name win over a suggested one', async () => {
            const { wrapper } = mountField({ reply: twoNames });
            await flushPromises();

            await wrapper.find('[data-column="title"] select').setValue('name');
            expect(lastUpdate(wrapper)).toEqual({ title: 'name' });

            await wrapper.setProps({ value: { title: 'name' } });
            expect(shown(wrapper)).toEqual({ programname: 'fact', title: 'name', college: 'group' });
        });

        it('shows the column that loses a single role to another column chosen for it', async () => {
            const { wrapper } = mountField({ reply: twoNames, value: { college: 'name' } });
            await flushPromises();

            expect(shown(wrapper)).toEqual({ programname: 'fact', title: 'fact', college: 'name' });
            expect(wrapper.find('[role="alert"]').exists()).toBe(false);
        });
    });

    it('labels each select with its column header', async () => {
        const { wrapper } = mountField();
        await flushPromises();

        for (const row of wrapper.findAll('tbody tr')) {
            const select = row.find('select');
            expect(select.attributes('id')).toBeTruthy();
            expect(row.find('label').attributes('for')).toBe(select.attributes('id'));
        }
        expect(wrapper.find('[data-column="college"] label').text()).toBe('College');
    });

    it('treats a stored empty list as no choices', async () => {
        const { wrapper } = mountField({ value: [] });
        await flushPromises();

        expect(wrapper.find('[data-column="location"] select').element.value).toBe('fact');
        await wrapper.find('[data-column="location"] select').setValue('filter');
        expect(lastUpdate(wrapper)).toEqual({ location: 'filter' });
    });

    it('asks for a table and fetches nothing when none is chosen', async () => {
        const { wrapper, get } = mountField({ tableValue: [] });
        await flushPromises();

        expect(get).not.toHaveBeenCalled();
        expect(wrapper.text()).toContain('Choose a table to list its columns.');
        expect(wrapper.find('table').exists()).toBe(false);
    });

    it('says it is loading while the columns are fetched', async () => {
        let finish;
        const get = vi.fn(() => new Promise((resolve) => { finish = resolve; }));
        const { wrapper } = mountField({ get });
        await nextTick();

        expect(wrapper.find('[role="status"]').text()).toBe("Loading the table's columns.");
        finish({ data: { columns } });
        await flushPromises();
        expect(wrapper.find('[role="status"]').exists()).toBe(false);
    });

    it('drops a reply for a table no longer chosen', async () => {
        const pending = {};
        const get = vi.fn((url) => new Promise((resolve) => { pending[url] = resolve; }));
        const { wrapper, state } = mountField({ get, values: { page_builder: [{ table: ['first'] }] } });
        await nextTick();

        // Choose another table, then let the first table's reply arrive last
        state.values.page_builder[0].table = ['second'];
        await nextTick();
        expect(get).toHaveBeenCalledTimes(2);
        pending['/cp/filtered-list/tables/second/columns']({ data: { columns: [{ key: 'title', label: 'Title', suggested: 'name' }] } });
        await flushPromises();
        pending['/cp/filtered-list/tables/first/columns']({ data: { columns } });
        await flushPromises();

        expect(Object.keys(shown(wrapper))).toEqual(['title']);
    });

    it('clears the choices when another table is chosen, and not on first load', async () => {
        const { wrapper, state } = mountField({ values: { page_builder: [{ table: ['first'] }] }, value: { location: 'filter' } });
        await flushPromises();
        expect(wrapper.emitted('update:value')).toBeUndefined();

        state.values.page_builder[0].table = ['second'];
        await flushPromises();

        expect(lastUpdate(wrapper)).toEqual({});
    });

    it('warns when the table has no header row', async () => {
        const { wrapper } = mountField({ reply: { data: { columns: [] } } });
        await flushPromises();

        expect(wrapper.find('[role="alert"]').text()).toBe('The table has no header row, so the block has no columns to read.');
    });

    it('warns when no column holds the Name role, and stops once one does', async () => {
        const { wrapper } = mountField({ value: { programname: 'fact' } });
        await flushPromises();

        expect(wrapper.find('[role="alert"]').text()).toContain('No column holds the Name role');
        await wrapper.setProps({ value: {} });
        expect(wrapper.find('[role="alert"]').exists()).toBe(false);
    });

    it('names a refused request, a missing table and any other failure', async () => {
        const failing = async (status) => {
            const { wrapper } = mountField({ reply: Object.assign(new Error(String(status)), { response: { status } }) });
            await flushPromises();
            return wrapper.find('[role="alert"]').text();
        };

        expect(await failing(403)).toContain('You cannot edit the chosen table');
        expect(await failing(404)).toContain('The chosen table was not found');
        expect(await failing(500)).toContain("The table's columns could not be loaded");
    });

    it('disables the selects and Reset when the field is read only', async () => {
        const { wrapper } = mountField({ value: { location: 'filter' }, readOnly: true });
        await flushPromises();

        expect(wrapper.find('[data-column="location"] select').attributes('disabled')).toBeDefined();
        expect(wrapper.find('[data-column="location"] button').attributes('disabled')).toBeDefined();
    });
});

// cspell:ignore programname describedby
