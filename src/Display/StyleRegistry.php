<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Display;

use InvalidArgumentException;

/**
 * The display styles the Filtered List block offers: the three built in, and any a site or
 * another add-on registers.
 *
 * The container holds one registry, so a provider adds a style by resolving it in its own boot
 * method and calling `register()`. The block's Display Style select lists every registered style
 * in registration order, and the block renders a chosen style by including its view inside the
 * block's own markup, after the search form. Cards is the fallback for a saved style that is no
 * longer registered, so it cannot be replaced; there is no way to remove a style.
 */
final class StyleRegistry
{
    /**
     * The style a block shows when its saved style is not registered.
     */
    public const string DEFAULT = 'cards';

    /**
     * Each style's label and view, by slug, in registration order.
     *
     * @var array<string, array{label: string, view: string}>
     */
    private array $styles;

    /**
     * Start with the three built-in styles. They are set here rather than as the property's
     * default, so the lines run and coverage can tie each one to the tests that read it.
     */
    public function __construct()
    {
        $this->styles = [
            self::DEFAULT => ['label' => 'Cards with filters', 'view' => 'filtered_list.cards'],
            'list' => ['label' => 'Compact list', 'view' => 'filtered_list.list'],
            'table' => ['label' => 'Sortable table', 'view' => 'filtered_list.table'],
        ];
    }

    /**
     * Add a style, or replace one registered earlier, other than cards.
     *
     * @param  string  $slug  What the block saves: lowercase letters, digits, hyphens and underscores, starting with a letter or digit, since it also becomes part of a class name.
     * @param  string  $label  What the Display Style select shows.
     * @param  string  $view  The Blade view that renders the items, such as `my-addon::filtered-list.gallery`.
     *
     * @throws InvalidArgumentException When the slug is not one, the label or view is blank, or the slug is cards.
     */
    public function register(string $slug, string $label, string $view): void
    {
        // Check each part, naming the one that is wrong
        if (preg_match('/\A[a-z0-9][a-z0-9_-]*\z/', $slug) !== 1) {
            throw new InvalidArgumentException(sprintf('A Filtered List display style needs a slug of lowercase letters, digits, hyphens and underscores; "%s" is not one.', $slug));
        }

        if (trim($label) === '') {
            throw new InvalidArgumentException(sprintf('The Filtered List display style "%s" needs a label for the Display Style select.', $slug));
        }

        if (trim($view) === '') {
            throw new InvalidArgumentException(sprintf('The Filtered List display style "%s" needs a view to render its items.', $slug));
        }

        if ($slug === self::DEFAULT) {
            throw new InvalidArgumentException('The Filtered List display style "cards" is what a block falls back to, so it cannot be replaced; register the style under a slug of its own.');
        }

        $this->styles[$slug] = ['label' => trim($label), 'view' => trim($view)];
    }

    /**
     * Whether a style is registered under the value.
     *
     * @param  mixed  $slug  The value a block saved.
     */
    public function has(mixed $slug): bool
    {
        return is_string($slug) && isset($this->styles[$slug]);
    }

    /**
     * The view of the style registered under the value, or of cards when none is.
     *
     * @param  mixed  $slug  The value a block saved.
     */
    public function view(mixed $slug): string
    {
        return is_string($slug) && isset($this->styles[$slug]) ? $this->styles[$slug]['view'] : $this->styles[self::DEFAULT]['view'];
    }

    /**
     * Each style's label by slug, in registration order, for the Display Style select.
     *
     * @return array<string, string> The labels.
     */
    public function options(): array
    {
        return array_map(static fn (array $style): string => $style['label'], $this->styles);
    }
}
