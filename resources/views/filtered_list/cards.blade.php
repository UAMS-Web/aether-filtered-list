{{--
    The Filtered List block's cards style: the filter form, the result count, the cards and each card's details window.

    Rendered by the `filtered_list` tag inside the block's page builder wrapper, which carries the level-two heading,
    so each item's name is a level-three heading. Blade escapes every value printed here; every cell is plain text.

    Works without JavaScript: the filter form stays hidden, each card shows its description and page link, and each
    name is text. The search and filter script removes the form's `hidden` attribute, filters the cards by their
    `data-search` and `data-fl-g-<group>` attributes, hides each card's inline details, and shows the name button
    that opens the card's `<dialog>`.

    The script and the stylesheet are loaded from here, so only a page with the block requests them; a module and a
    stylesheet load once however many blocks the page holds. The stylesheet comes first, so the cards render styled.

    Variables: $id, $heading, $script, $stylesheet, $cards, $groups, $plural, $showFilters, $filtersWidth, $count, $strings (from
    UAMSWeb\Aether\FilteredList\Tags\FilteredList).
--}}
<div class="uamsweb-filtered-list" id="{{ $id }}" data-filtered-list data-strings="{{ json_encode($strings) }}">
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

    <ul class="uamsweb-filtered-list__list" data-fl-list>
        @foreach ($cards as $card)
            @php
                $item = $card['item'];
                $dialog = $id.'-dialog-'.$card['index'];
                $details = $item->description !== '' || $item->url !== '';
            @endphp
            <li class="uamsweb-filtered-list__card" data-fl-card @foreach ($card['attributes'] as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
                <h3 class="uamsweb-filtered-list__name">
                    @if ($details)
                        <button type="button" class="uamsweb-filtered-list__open" aria-haspopup="dialog" aria-controls="{{ $dialog }}" data-fl-open hidden>{{ $item->displayName() }}</button>
                        <span data-fl-name>{{ $item->displayName() }}</span>
                    @else
                        <span data-fl-name>{{ $item->displayName() }}</span>
                    @endif
                </h3>

                @if ($item->group !== '' || $item->subgroup !== '')
                    <p class="uamsweb-filtered-list__item-group">
                        {{ $item->group }}
                        @if ($item->subgroup !== '')
                            <span class="uamsweb-filtered-list__item-subgroup">{{ $item->subgroup }}</span>
                        @endif
                    </p>
                @endif

                @if ($card['facts'] !== [])
                    <dl class="uamsweb-filtered-list__facts">
                        @foreach ($card['facts'] as $fact)
                            <div class="uamsweb-filtered-list__fact">
                                <dt>{{ $fact['label'] }}</dt>
                                <dd>{{ implode(', ', $fact['values']) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if ($details)
                    <div class="uamsweb-filtered-list__details" data-fl-details>
                        @include('filtered_list.details', ['item' => $item])
                    </div>

                    <dialog class="uamsweb-filtered-list__dialog" id="{{ $dialog }}" aria-labelledby="{{ $dialog }}-title" data-fl-dialog>
                        <div class="uamsweb-filtered-list__dialog-inner">
                            <button type="button" class="uamsweb-filtered-list__close" data-fl-close>
                                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                <span class="sr-only">Close</span>
                            </button>
                            <h2 class="uamsweb-filtered-list__dialog-title" id="{{ $dialog }}-title">{{ $item->displayName() }}</h2>
                            @include('filtered_list.details', ['item' => $item])
                        </div>
                    </dialog>
                @endif
            </li>
        @endforeach
    </ul>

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
