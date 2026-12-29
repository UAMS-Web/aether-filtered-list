A site or another add-on can offer its own way of showing a Filtered List block (a gallery, a map, a timeline) without editing this add-on. It registers a display style, and the block's **Display Style** select offers it beside the three built in.

## Steps

1. Write a Blade view that renders the items. The block includes it inside its own markup, after the search form and the result count, and passes it the same variables the built-in styles use:

   - `$cards`: one entry per item with a name, in alphabetical order by name, with numbers in a name compared by value ("Item 2" before "Item 10"). Each holds `item` (the item, with `name`, `subtitle`, `group`, `subgroup`, `description` and `url`, and `displayName()` for the name with its subtitle), `facts` (the facts a card shows, each with a `label` and `values`), `summary` (the group and facts on one line, as the compact list shows them), `cells` (the table's cells), `attributes` (what the script filters by) and `index`.
   - `$headers` and `$nameHeader`: the table's column headers.
   - `$id`, `$heading`, `$plural`, `$style`: the block's element id, heading, plural noun and the chosen style's slug.

   Put `data-fl-list` on the element holding the items, and `data-fl-card` with every entry of `attributes` on each item, or the search and filters cannot reach them:

   ```blade
   {{-- resources/views/filtered-list/gallery.blade.php --}}
   <div class="gallery" data-fl-list>
       @foreach ($cards as $card)
           <figure data-fl-card @foreach ($card['attributes'] as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
               <figcaption>{{ $card['item']->displayName() }}</figcaption>
           </figure>
       @endforeach
   </div>
   ```

2. Register the style from a service provider's `boot()` method, with a slug, the label the select shows, and the view:

   ```php
   use UAMSWeb\Aether\FilteredList\Display\StyleRegistry;

   public function boot(): void
   {
       $this->loadViewsFrom(__DIR__.'/../resources/views', 'my-addon');

       $this->app->make(StyleRegistry::class)->register('gallery', 'Photo gallery', 'my-addon::filtered-list.gallery');
   }
   ```

3. Reload the Control Panel. The block's **Display Style** select lists **Photo gallery** after the built-in styles, and a block saved with it renders through the view, with the block's own heading, search, filters and result count around it.

## What the registry accepts

- **The slug** is what the block saves, and becomes part of the block's class name (`uamsweb-filtered-list--gallery`): lowercase letters, digits, hyphens and underscores, starting with a letter or digit.
- **The label and the view** cannot be blank. A registration that breaks any of these rules throws an `InvalidArgumentException` naming the part that is wrong, and registers nothing.
- **Registering a slug again** replaces that style, so a site can restyle `list` or `table` with its own view. Cards cannot be replaced: it is what a block falls back to.

## When a style goes away

A block saved with a style that is no longer registered, or whose view cannot be found, renders as cards until an editor picks another style.

## Reference

- [Reference](Reference.md): the block's fields.
