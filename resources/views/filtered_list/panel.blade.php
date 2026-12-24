{{--
    The Filtered List block's panel: the stylesheet, the filter form, the result count, the items in the chosen
    display style, and the empty message.

    Rendered by the `filtered_list` tag inside the block's page builder wrapper, which carries the level-two heading.
    Blade escapes every value printed here; every cell is plain text. The style's own view (`filtered_list.cards`,
    `filtered_list.list`, `filtered_list.table`, or the view another add-on registered on the `StyleRegistry`) renders
    the items, each carrying `data-fl-card` and the
    `data-search` and `data-fl-g-<group>` attributes the script filters by, so search and filters work the same in
    every style.

    Works without JavaScript: the filter form stays hidden and every item shows. The script removes the form's
    `hidden` attribute and filters the items.

    The script and the stylesheet are loaded from here, so only a page with the block requests them; a module and a
    stylesheet load once however many blocks the page holds. The stylesheet comes first, so the items render styled.

    Variables: $id, $heading, $style, $styleView, $script, $stylesheet, $cards, $headers, $nameHeader, $groups, $plural,
    $showFilters, $filtersWidth, $count, $strings (from UAMSWeb\Aether\FilteredList\Tags\FilteredList).
--}}
<div class="uamsweb-filtered-list uamsweb-filtered-list--{{ $style }}" id="{{ $id }}" data-filtered-list data-strings="{{ json_encode($strings) }}">
    <link rel="stylesheet" href="{{ $stylesheet }}">

    @if ($showFilters)
        <form class="uamsweb-filtered-list__filters uamsweb-filtered-list__filters--{{ $filtersWidth }}" role="search" aria-label="Filter {{ $heading }}" data-fl-filters hidden>
            <div class="uamsweb-filtered-list__field uamsweb-filtered-list__field--search">
                <label for="{{ $id }}-search">Search {{ $plural }}</label>
                <input type="search" id="{{ $id }}-search" name="search" autocomplete="off" spellcheck="false" data-fl-search>
            </div>

            @foreach ($groups as $index => $group)
                @if ($group->dropdown)
                    <div class="uamsweb-filtered-list__field" data-fl-group="{{ $index }}">
                        <label for="{{ $id }}-{{ $group->id }}">{{ $group->label }}</label>
                        <select id="{{ $id }}-{{ $group->id }}" name="{{ $group->id }}">
                            <option value="">All</option>
                            @foreach ($group->choices as $position => $choice)
                                <option value="{{ $position }}">{{ $choice }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <fieldset class="uamsweb-filtered-list__group" data-fl-group="{{ $index }}">
                        <legend>{{ $group->label }}</legend>
                        @foreach ($group->choices as $position => $choice)
                            <div class="uamsweb-filtered-list__check">
                                <input type="checkbox" id="{{ $id }}-{{ $group->id }}-{{ $position }}" name="{{ $group->id }}" value="{{ $position }}">
                                <label for="{{ $id }}-{{ $group->id }}-{{ $position }}">{{ $choice }}</label>
                            </div>
                        @endforeach
                    </fieldset>
                @endif
            @endforeach

            @if ($groups !== [])
                <div class="uamsweb-filtered-list__actions">
                    <button type="reset" class="uamsweb-filtered-list__reset">Reset filters</button>
                </div>
            @endif
        </form>
    @endif

    <p class="uamsweb-filtered-list__status" role="status" data-fl-status>{{ $count }}</p>

    @include($styleView)

    <div class="uamsweb-filtered-list__empty" data-fl-empty hidden>
        @if ($groups === [])
            <p>No {{ $plural }} match your search.</p>
            <button type="button" class="uamsweb-filtered-list__reset" data-fl-reset>Clear search</button>
        @else
            <p>No {{ $plural }} match your search and filters.</p>
            <button type="button" class="uamsweb-filtered-list__reset" data-fl-reset>Reset filters</button>
        @endif
    </div>

    <script type="module" src="{{ $script }}"></script>
</div>
