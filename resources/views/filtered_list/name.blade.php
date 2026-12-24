{{--
    An item's name, as a level-three heading: a button that opens its details window once the script runs, and
    text until then. Used by the cards and compact list styles.
    Variables: $item, $dialog (the window's id), $details (whether the item has a description or a page link).
--}}
<h3 class="uamsweb-filtered-list__name">
    @if ($details)
        <button type="button" class="uamsweb-filtered-list__open" aria-haspopup="dialog" aria-controls="{{ $dialog }}" data-fl-open hidden>{{ $item->displayName() }}</button>
        <span data-fl-name>{{ $item->displayName() }}</span>
    @else
        <span data-fl-name>{{ $item->displayName() }}</span>
    @endif
</h3>
