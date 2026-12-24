<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Tags;

use Statamic\Auth\User as StatamicUser;
use Statamic\Entries\Entry;
use Statamic\Facades\Entry as Entries;
use Statamic\Facades\User;
use Statamic\Fields\Value;
use Statamic\Tags\Tags;
use UAMSWeb\Aether\FilteredList\Display\CardsView;
use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\FilteredList\Table\Column;
use UAMSWeb\Aether\FilteredList\Table\Item;
use UAMSWeb\Aether\FilteredList\Table\ItemParser;

/**
 * `{{ filtered_list }}...{{ /filtered_list }}`: reads the Filtered List block's table on every
 * request and gives the pair two variables.
 *
 * - `filtered_list_panel`: the block's list, filter form and details windows, as HTML, or empty
 *   when the block cannot render.
 * - `filtered_list_notice`: why the block cannot render, for a person who can use the Control
 *   Panel, or empty. Visitors never get one.
 *
 * The page stores only the block's settings, so a change to the table shows on the next request.
 */
final class FilteredList extends Tags
{
    /**
     * The tag's handle.
     *
     * @var string
     */
    protected static $handle = 'filtered_list';

    /**
     * The view the panel is rendered from. It includes the chosen style's own view,
     * `filtered_list.<style>`.
     */
    public const string VIEW = 'filtered_list.panel';

    /**
     * The display styles, the values the block's **Display Style** field saves. The first is the
     * default, and what a saved style that no longer exists renders as.
     */
    public const array STYLES = ['cards', 'list', 'table'];

    /**
     * How many blocks this process has rendered, so each block's element ids are unique on a page,
     * or null before the first. The count starts where it is incremented rather than here, because
     * a property's default is not an executable line and so no test is ever run against it.
     */
    private static ?int $rendered = null;

    /**
     * Parse the pair's content with the panel or the notice.
     *
     * @return string The parsed content.
     */
    public function index(): string
    {
        return (string) $this->parse($this->state());
    }

    /**
     * The panel or the notice for the block in the tag's context.
     *
     * @return array{filtered_list_panel: string, filtered_list_notice: string} The two variables.
     */
    public function state(): array
    {
        // Find the chosen table, the one thing the block cannot render without
        $id = $this->tableId();
        $entry = $id === null ? null : Entries::find($id);
        $config = config(ServiceProvider::CONFIG_KEY);
        $config = is_array($config) ? $config : [];

        if ($id === null) {
            return self::notice('Choose a table in the Filtered List block.');
        }

        if (! $entry instanceof Entry || $entry->collectionHandle() !== ServiceProvider::sourceCollection()) {
            return self::notice('The Filtered List block’s table was not found. It may have been deleted.');
        }

        // Read the table's rows with the roles an editor chose
        $field = is_string($config['table_field'] ?? null) ? $config['table_field'] : 'table_data';
        $rows = $entry->get($field);
        $roles = $this->raw('column_roles', []);
        $parsed = ItemParser::fromConfig($config)->parse(is_array($rows) ? $rows : [], is_array($roles) ? $roles : []);

        if ($parsed['missing'] !== []) {
            return self::notice('The Filtered List block’s table has no name column. Choose the column that holds the names under Column Roles.');
        }

        if ($this->text('block_heading') === '') {
            return self::notice('The Filtered List block needs a heading.');
        }

        return ['filtered_list_panel' => $this->panel($parsed, $config), 'filtered_list_notice' => ''];
    }

    /**
     * Render the panel.
     *
     * @param  array{items: list<Item>, columns: list<Column>, missing: list<string>}  $parsed  The parsed table.
     * @param  array<array-key, mixed>  $config  The add-on's config.
     * @return string The panel's HTML.
     */
    private function panel(array $parsed, array $config): string
    {
        // Read the block's settings, with the defaults the fieldset documents
        $singular = $this->text('item_singular');
        $plural = $this->text('item_plural');
        [$singular, $plural] = $singular === '' || $plural === '' ? ['item', 'items'] : [$singular, $plural];
        $optionsLabel = $this->text('options_label');
        $optionsLabel = $optionsLabel === '' ? 'Options' : $optionsLabel;

        $maxCheckboxes = is_int($config['checkbox_max_choices'] ?? null) ? $config['checkbox_max_choices'] : 8;
        $filtersWidth = $this->text('filters_width') === 'wide' ? 'wide' : 'content';
        $groups = CardsView::groups($parsed['items'], $parsed['columns'], $optionsLabel, $maxCheckboxes);
        $total = count($parsed['items']);

        // Show the chosen style, or cards for one this add-on does not offer
        $style = $this->text('display_style');
        $style = in_array($style, self::STYLES, true) ? $style : self::STYLES[0];

        $headers = CardsView::tableHeaders($parsed['columns'], $optionsLabel);

        // Build each item's view, with what every style shows of it
        $cards = [];

        foreach ($parsed['items'] as $index => $item) {
            $cards[] = [
                'item' => $item,
                'facts' => CardsView::facts($item, $parsed['columns'], $optionsLabel),
                'summary' => CardsView::summary($item, $parsed['columns'], $optionsLabel),
                'cells' => array_map(static fn (array $header): string => CardsView::tableCell($item, $header['key']), $headers),
                'attributes' => CardsView::itemAttributes($item, $groups),
                'index' => $index + 1,
            ];
        }

        // Number this block after the ones already rendered
        self::$rendered = (self::$rendered ?? 0) + 1;

        /** @var view-string $name */
        $name = self::VIEW;
        $view = view($name, [
            'id' => 'filtered-list-'.self::$rendered,
            'heading' => $this->text('block_heading'),
            'style' => $style,
            'headers' => $headers,
            // The name column's header is the block's own noun: "Program", or "Item" when none is set
            'nameHeader' => mb_strtoupper(mb_substr($singular, 0, 1)).mb_substr($singular, 1),
            'script' => ServiceProvider::scriptUrl(),
            'stylesheet' => ServiceProvider::stylesheetUrl(),
            'cards' => $cards,
            'groups' => $groups,
            'plural' => $plural,
            'showFilters' => $this->raw('show_filters', true) !== false && $total > 1,
            'filtersWidth' => $filtersWidth,
            'count' => $total.' '.($total === 1 ? $singular : $plural),
            'strings' => [
                'showing' => 'Showing :shown of :total '.$plural,
                'all' => 'Showing all :total '.$plural,
            ],
        ]);

        return $view->render();
    }

    /**
     * The id of the chosen table entry, from the `table` field's value in any of the shapes a
     * context gives it, or null when none is chosen.
     *
     * @return string|null The entry id.
     */
    private function tableId(): ?string
    {
        $value = $this->context->get('table');
        $value = $value instanceof Value ? $value->raw() : $value;

        // An augmented value: a query or a collection of entries, both answering first(), or the entry itself
        if (is_object($value) && method_exists($value, 'first')) {
            $value = $value->first();
        }

        if ($value instanceof Entry) {
            $value = $value->id();
        }

        // The stored value: a list holding one id, or the id
        if (is_array($value)) {
            $value = reset($value);
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * A field's stored value from the context.
     *
     * @param  string  $handle  The field's handle.
     * @param  mixed  $default  The value when the context has none.
     * @return mixed The value.
     */
    private function raw(string $handle, mixed $default): mixed
    {
        $value = $this->context->get($handle);
        $value = $value instanceof Value ? $value->raw() : $value;

        return $value ?? $default;
    }

    /**
     * A text field's value from the context, trimmed, or empty.
     *
     * @param  string  $handle  The field's handle.
     * @return string The text.
     */
    private function text(string $handle): string
    {
        $value = $this->raw($handle, '');

        return is_string($value) ? trim($value) : '';
    }

    /**
     * The variables for a block that cannot render: a notice for a person who can use the Control
     * Panel, and nothing for anyone else.
     *
     * @param  string  $message  The notice.
     * @return array{filtered_list_panel: string, filtered_list_notice: string} The two variables.
     */
    private static function notice(string $message): array
    {
        $user = User::current();
        $editor = $user instanceof StatamicUser && $user->can('access cp');

        return ['filtered_list_panel' => '', 'filtered_list_notice' => $editor ? $message : ''];
    }
}
