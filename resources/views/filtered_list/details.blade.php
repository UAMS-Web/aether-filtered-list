{{--
    An item's description and page link, which a card shows without JavaScript and its details window shows with it.

    Variables: $item (UAMSWeb\Aether\FilteredList\Table\Item).
--}}
@if ($item->description !== '')
    <p class="uamsweb-filtered-list__description">{{ $item->description }}</p>
@endif
@if ($item->url !== '')
    <p class="uamsweb-filtered-list__cta-wrap"><a class="uamsweb-filtered-list__cta" href="{{ $item->url }}">Visit the page for {{ $item->displayName() }}</a></p>
@endif
