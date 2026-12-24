<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Fieldtypes;

use Statamic\Fields\Fieldtype;
use UAMSWeb\Aether\FilteredList\Table\Column;

/**
 * The block's column roles field: one row per column of the chosen table, each with a role.
 *
 * The Control Panel component reads the table chosen in the sibling field the
 * `source_field` config option names (`table` by default) and lists its columns
 * from the columns route. The value holds only the roles an editor changed,
 * keyed by the column's normalized header, so a column added to the table later
 * takes its default role.
 */
class FilteredListColumns extends Fieldtype
{
    /**
     * The handle a fieldset names the fieldtype by.
     *
     * @var string
     */
    protected static $handle = 'filtered_list_columns';

    /**
     * The Vue component the Control Panel renders, registered as `filtered_list_columns-fieldtype`.
     *
     * @var string
     */
    protected $component = 'filtered_list_columns';

    /**
     * Whether the blueprint builder offers the fieldtype: never, since it exists only for the block.
     */
    #[\Override]
    public function selectable(): bool
    {
        return false;
    }

    /**
     * What the component needs before any table is chosen.
     *
     * @return array{url: string, roles: list<array{value: string, label: string}>, tableField: string} The columns route with `__entry__` in place of the entry id, the roles with their labels, and the sibling field holding the table.
     */
    #[\Override]
    public function preload(): array
    {
        // List the roles in the order the editor reads them
        $roles = [];
        foreach (Column::labels() as $role => $label) {
            $translated = __($label);
            $roles[] = ['value' => $role, 'label' => is_string($translated) ? $translated : $label];
        }

        $tableField = $this->config('source_field');
        $url = cp_route('filtered-list.columns', ['table' => '__entry__']);

        return [
            'url' => is_string($url) ? $url : '',
            'roles' => $roles,
            'tableField' => is_string($tableField) && $tableField !== '' ? $tableField : 'table',
        ];
    }

    /**
     * The stored roles, for the component.
     *
     * @param  mixed  $data  The stored value.
     * @return array<string, string> The roles an editor chose, keyed by column key.
     */
    #[\Override]
    public function preProcess($data): array
    {
        return self::roles($data);
    }

    /**
     * The roles to store: only known roles under a column key, or null when there are none.
     *
     * @param  mixed  $data  The component's value.
     * @return array<string, string>|null The roles an editor chose, keyed by column key.
     */
    #[\Override]
    public function process($data): ?array
    {
        $roles = self::roles($data);

        return $roles === [] ? null : $roles;
    }

    /**
     * Keep the entries of a value that name a known role under a non-empty string key.
     *
     * @param  mixed  $data  A stored or submitted value.
     * @return array<string, string> The roles, keyed by column key.
     */
    private static function roles(mixed $data): array
    {
        $roles = [];
        foreach (is_array($data) ? $data : [] as $key => $role) {
            if (is_string($key) && $key !== '' && in_array($role, Column::roles(), true)) {
                $roles[$key] = $role;
            }
        }

        return $roles;
    }
}
