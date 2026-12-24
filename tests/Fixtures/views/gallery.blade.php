{{-- A display style another add-on registers, for tests: one figure per item, carrying the attributes the script filters by. --}}
<div class="test-gallery" data-fl-list>
    @foreach ($cards as $card)
        <figure class="test-gallery__item" data-fl-card @foreach ($card['attributes'] as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
            <figcaption>{{ $card['item']->name }}: {{ $card['summary'] }}</figcaption>
        </figure>
    @endforeach
</div>
