<!--
 * The Filtered List block's column roles field. It reads the table entry chosen in the
 * sibling field the `tableField` meta names, lists that table's columns from the columns
 * route, and gives each a role select. The value holds only the roles an editor changed,
 * keyed by the column's normalized header; choosing a column's default role, or Reset,
 * removes its key.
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
                                :aria-describedby="isChanged(column) ? defaultId(column) : null"
                                @change="setRole(column, $event.target.value)"
                            >
                                <option v-for="role in roles" :key="role.value" :value="role.value">
                                    {{ role.label }}
                                </option>
                            </select>
                            <span v-if="isChanged(column)" :id="defaultId(column)" class="filtered-list-columns__default">
                                {{ __('Suggested: :role', { role: roleLabel(column.role) }) }}
                            </span>
                        </td>
                        <td>
                            <button
                                v-if="isChanged(column)"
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
         * The sibling sits beside this field: same path, last key replaced.
         *
         * @returns {string|null}
         */
        tableId() {
            const keys = [...this.fieldPathKeysOrHandle];
            keys[keys.length - 1] = this.meta?.tableField ?? 'table';
            let value = this.publishContainer?.values ?? {};
            for (const key of keys) {
                value = value?.[key];
            }
            const id = Array.isArray(value) ? value[0] : value;

            return typeof id === 'string' && id !== '' ? id : null;
        },

        /** @returns {string[]} The keys of this field's path in the publish values. */
        fieldPathKeysOrHandle() {
            return (this.fieldPathPrefix || this.handle).split('.');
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
            if (!this.columns.some((column) => this.roleFor(column) === 'name')) {
                return this.__('No column holds the Name role, so the block shows no items. Give one column the Name role.');
            }

            return null;
        },
    },

    watch: {
        tableId: {
            immediate: true,
            handler(id) {
                this.loadColumns(id);
            },
        },
    },

    methods: {
        /**
         * Fetch the chosen table's columns and their default roles.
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
         * The role a column holds: the editor's choice, or its default.
         *
         * @param {{key: string, role: string}} column
         * @returns {string}
         */
        roleFor(column) {
            return this.chosen[column.key] ?? column.role;
        },

        /** @returns {boolean} Whether an editor's choice overrides the column's default. */
        isChanged(column) {
            return Object.prototype.hasOwnProperty.call(this.chosen, column.key) && this.chosen[column.key] !== column.role;
        },

        /**
         * Store a role for a column; choosing its default removes the key instead.
         *
         * @param {{key: string, role: string}} column
         * @param {string} role
         */
        setRole(column, role) {
            const next = { ...this.chosen };
            if (role === column.role) {
                delete next[column.key];
            } else {
                next[column.key] = role;
            }
            this.update(next);
        },

        /** Remove a column's stored role, so it takes its default. */
        resetRole(column) {
            this.setRole(column, column.role);
        },

        /** @returns {string} The label of a role handle. */
        roleLabel(role) {
            return this.roles.find((option) => option.value === role)?.label ?? role;
        },

        /** @returns {string} An id unique to this field and column. */
        selectId(column) {
            return `${this.id || this.handle}-role-${column.key}`;
        },

        /** @returns {string} The id of the line naming a changed column's default. */
        defaultId(column) {
            return `${this.selectId(column)}-default`;
        },
    },
};
</script>
