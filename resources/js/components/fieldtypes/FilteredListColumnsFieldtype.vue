<!--
 * The Filtered List block's column roles field. It reads the table entry chosen in the
 * sibling field the `tableField` meta names, lists that table's columns from the columns
 * route, and gives each a role select. The value holds only the roles an editor chose,
 * keyed by the column's normalized header; a choice the column would take anyway is not
 * stored, and Reset removes one. Each select shows the role the block gives the column,
 * worked out the way the parser does: choices claim their roles first, then each role one
 * column at most holds goes to its first holder, and any other claimant is shown as a fact.
 -->
<template>
    <div class="filtered-list-columns">
        <p v-if="!tableId" class="filtered-list-columns__message">
            {{ __('Choose a table to list its columns.') }}
        </p>
        <p v-else-if="loading" class="filtered-list-columns__message" role="status">
            {{ __("Loading the table's columns.") }}
        </p>
        <p v-else-if="error" class="filtered-list-columns__notice" role="alert">
            {{ error }}
        </p>
        <template v-else>
            <p v-if="notice" class="filtered-list-columns__notice" role="alert">
                {{ notice }}
            </p>
            <table v-if="columns.length" class="filtered-list-columns__table">
                <caption class="sr-only">{{ __('Column roles') }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ __('Column') }}</th>
                        <th scope="col">{{ __('Role') }}</th>
                        <th scope="col"><span class="sr-only">{{ __('Reset') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="column in columns" :key="column.key" :data-column="column.key">
                        <th scope="row">
                            <label :for="selectId(column)">{{ column.label || column.key }}</label>
                        </th>
                        <td>
                            <select
                                :id="selectId(column)"
                                :value="roleFor(column)"
                                :disabled="isReadOnly"
                                :aria-describedby="note(column) ? noteId(column) : null"
                                @change="setRole(column, $event.target.value)"
                            >
                                <option v-for="role in roles" :key="role.value" :value="role.value">
                                    {{ __(role.label) }}
                                </option>
                            </select>
                            <span v-if="note(column)" :id="noteId(column)" class="filtered-list-columns__note">
                                {{ note(column) }}
                            </span>
                        </td>
                        <td>
                            <button
                                v-if="isChosen(column)"
                                type="button"
                                class="filtered-list-columns__reset"
                                :disabled="isReadOnly"
                                :aria-label="__('Reset :column to its suggested role', { column: column.label || column.key })"
                                @click="resetRole(column)"
                            >
                                {{ __('Reset') }}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </template>
    </div>
</template>

<script>
// Options API, so the component reads value, meta, update() and publishContainer from the mixin.
import { FieldtypeMixin as Fieldtype } from '@statamic/cms';

export default {
    mixins: [Fieldtype],

    data() {
        return {
            columns: [],
            loading: false,
            error: null,
            // The id of the request in flight, so a reply for a table no longer chosen is dropped
            request: 0,
        };
    },

    computed: {
        /**
         * The roles an editor chose, keyed by column key. A stored empty value arrives as a list.
         *
         * @returns {Object<string, string>}
         */
        chosen() {
            return this.value && typeof this.value === 'object' && !Array.isArray(this.value) ? this.value : {};
        },

        /** @returns {Array<{value: string, label: string}>} The roles, in the order the editor reads them. */
        roles() {
            return this.meta?.roles ?? [];
        },

        /**
         * The id of the table entry chosen in the sibling field, or null when none is.
         *
         * Statamic passes a field inside a set the set's path as `fieldPathPrefix`
         * (`page_builder.0`), without the field's own handle, so the sibling's path is that
         * prefix and the sibling's handle; a top-level field has no prefix.
         *
         * @returns {string|null}
         */
        tableId() {
            const handle = this.meta?.tableField ?? 'table';
            const path = this.fieldPathPrefix ? `${this.fieldPathPrefix}.${handle}` : handle;
            let value = this.publishContainer?.values ?? {};
            for (const key of path.split('.')) {
                value = value?.[key];
            }
            const id = Array.isArray(value) ? value[0] : value;

            return typeof id === 'string' && id !== '' ? id : null;
        },

        /** @returns {Object<string, string>} The role the block gives each column, by key. */
        effective() {
            return this.resolve(this.chosen);
        },

        /**
         * A notice for a table the block cannot show: no header row, or no column holding the name.
         *
         * @returns {string|null}
         */
        notice() {
            if (this.columns.length === 0) {
                return this.__('The table has no header row, so the block has no columns to read.');
            }
            if (!Object.values(this.effective).includes('name')) {
                return this.__('No column holds the Name role, so the block shows no items. Give one column the Name role.');
            }

            return null;
        },
    },

    watch: {
        tableId: {
            immediate: true,
            handler(id, previous) {
                // A choice made for one table means nothing for another, so switching tables clears them
                if (previous && id !== previous && Object.keys(this.chosen).length > 0) {
                    this.update({});
                }
                this.loadColumns(id);
            },
        },
    },

    methods: {
        /**
         * Fetch the chosen table's columns and their suggested roles.
         *
         * @param {string|null} id The table entry's id.
         */
        async loadColumns(id) {
            const request = ++this.request;
            this.columns = [];
            this.error = null;
            if (!id) {
                this.loading = false;
                return;
            }

            this.loading = true;
            try {
                const url = String(this.meta?.url ?? '').replace('__entry__', encodeURIComponent(id));
                const response = await this.$axios.get(url);
                if (request === this.request) {
                    this.columns = Array.isArray(response.data?.columns) ? response.data.columns : [];
                }
            } catch (failure) {
                if (request === this.request) {
                    const status = failure?.response?.status;
                    this.error = status === 403
                        ? this.__('You cannot edit the chosen table, so its columns cannot be listed.')
                        : status === 404
                            ? this.__('The chosen table was not found among the tables this block can show.')
                            : this.__("The table's columns could not be loaded. Save the page and reload it to try again.");
                }
            } finally {
                if (request === this.request) {
                    this.loading = false;
                }
            }
        },

        /**
         * The role the block gives each column for a set of choices, as the parser works it out.
         *
         * @param {Object<string, string>} chosen The editor's choices, by column key.
         * @returns {Object<string, string>} The roles, by column key.
         */
        resolve(chosen) {
            const known = new Set(this.roles.map((role) => role.value));
            const single = new Set(this.meta?.singleRoles ?? []);
            const holders = {};

            // A choice claims its role before any suggestion can
            const picked = this.columns.map((column, index) => {
                const choice = Object.prototype.hasOwnProperty.call(chosen, column.key) && known.has(chosen[column.key])
                    ? chosen[column.key]
                    : null;
                if (choice !== null && !(choice in holders)) {
                    holders[choice] = index;
                }

                return choice ?? column.suggested;
            });

            // Each single role stays with its first holder; any other claimant shows as a fact
            const roles = {};
            this.columns.forEach((column, index) => {
                const role = picked[index];
                if (!(role in holders)) {
                    holders[role] = index;
                }
                roles[column.key] = single.has(role) && holders[role] !== index ? 'fact' : role;
            });

            return roles;
        },

        /** @returns {string} The role the block gives a column. */
        roleFor(column) {
            return this.effective[column.key];
        },

        /** @returns {boolean} Whether a choice is stored for the column. */
        isChosen(column) {
            return Object.prototype.hasOwnProperty.call(this.chosen, column.key);
        },

        /**
         * Store a role for a column, unless the column would take that role with no choice stored.
         *
         * @param {{key: string, suggested: string}} column
         * @param {string} role
         */
        setRole(column, role) {
            const without = { ...this.chosen };
            delete without[column.key];
            this.update(this.resolve(without)[column.key] === role ? without : { ...without, [column.key]: role });
        },

        /** Remove a column's stored choice, so it takes the role it would with none. */
        resetRole(column) {
            const without = { ...this.chosen };
            delete without[column.key];
            this.update(without);
        },

        /**
         * A line naming why a column's role is not its suggestion, or null when it is.
         *
         * @returns {string|null}
         */
        note(column) {
            const role = this.roleFor(column);
            if (role === column.suggested) {
                return null;
            }
            if (this.isChosen(column) && this.chosen[column.key] === role) {
                return this.__('Suggested: :role', { role: this.roleLabel(column.suggested) });
            }

            return this.__('Another column holds the :role role.', { role: this.roleLabel(this.isChosen(column) ? this.chosen[column.key] : column.suggested) });
        },

        /** @returns {string} The translated label of a role handle. */
        roleLabel(role) {
            return this.__(this.roles.find((option) => option.value === role)?.label ?? role);
        },

        /** @returns {string} An id unique to this field and column. */
        selectId(column) {
            return `${this.id || this.handle}-role-${column.key}`;
        },

        /** @returns {string} The id of the line explaining a column's role. */
        noteId(column) {
            return `${this.selectId(column)}-note`;
        },
    },
};
</script>
