{{--
    The cards style: a card per item with its name, group and facts, and its details window.
    Variables: the panel's (see filtered_list.panel).
--}}
<ul class="uamsweb-filtered-list__list" data-fl-list>
    @foreach ($cards as $card)
        @php
            $item = $card['item'];
            $dialog = $id.'-dialog-'.$card['index'];
            $details = $item->description !== '' || $item->url !== '';
        @endphp
        <li class="uamsweb-filtered-list__card" data-fl-card @foreach ($card['attributes'] as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
            @include('filtered_list.name')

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

            @include('filtered_list.window')
        </li>
    @endforeach
</ul>
