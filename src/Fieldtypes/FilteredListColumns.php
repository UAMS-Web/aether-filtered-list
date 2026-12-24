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
     * @return array{url: string, roles: list<array{value: string, label: string}>, singleRoles: list<string>, tableField: string} The columns route with `__entry__` in place of the entry id, the roles with their labels (the component translates them), the roles one column at most holds, and the sibling field holding the table.
     */
    #[\Override]
    public function preload(): array
    {
        // List the roles in the order the editor reads them
        $roles = [];
        foreach (Column::labels() as $role => $label) {
            $roles[] = ['value' => $role, 'label' => $label];
        }

        $tableField = $this->config('source_field');

        return [
            'url' => route('statamic.cp.filtered-list.columns', ['table' => '__entry__']),
            'roles' => $roles,
            'singleRoles' => Column::singleRoles(),
            'tableField' => is_string($tableField) && $tableField !== '' ? $tableField : 'table',
        ];
    }

    /**
     * The stored roles, for the component.
     *
     * @param  mixed  $data  The stored value.
     * @return array<array-key, string> The roles an editor chose, keyed by column key.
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
     * @return array<array-key, string>|null The roles an editor chose, keyed by column key.
     */
    #[\Override]
    public function process($data): ?array
    {
        $roles = self::roles($data);

        return $roles === [] ? null : $roles;
    }

    /**
     * Keep the entries of a value that name a known role under a non-empty key.
     *
     * A header of digits alone, such as `2024`, normalizes to a key PHP holds as an
     * integer, in a decoded request and in YAML alike, so an integer key is kept too.
     *
     * @param  mixed  $data  A stored or submitted value.
     * @return array<array-key, string> The roles, keyed by column key.
     */
    private static function roles(mixed $data): array
    {
        $roles = [];
        foreach (is_array($data) ? $data : [] as $key => $role) {
            if ($key !== '' && is_string($role) && in_array($role, Column::roles(), true)) {
                $roles[$key] = $role;
            }
        }

        return $roles;
    }
}
