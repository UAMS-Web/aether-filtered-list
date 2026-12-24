{{--
    The compact list style: a row per item with its name and a one-line summary of its group and facts. Without
    the script each row also shows its description and link; with it, the name opens the details window, as in the
    cards style.
    Variables: the panel's (see filtered_list.panel).
--}}
<ul class="uamsweb-filtered-list__list uamsweb-filtered-list__list--rows" data-fl-list>
    @foreach ($cards as $card)
        @php
            $item = $card['item'];
            $dialog = $id.'-dialog-'.$card['index'];
            $details = $item->description !== '' || $item->url !== '';
        @endphp
        <li class="uamsweb-filtered-list__row" data-fl-card @foreach ($card['attributes'] as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
            @include('filtered_list.name')

            @if ($card['summary'] !== '')
                <p class="uamsweb-filtered-list__summary">{{ $card['summary'] }}</p>
            @endif

            @include('filtered_list.window')
        </li>
    @endforeach
</ul>
