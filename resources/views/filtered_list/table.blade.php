{{--
    The sortable table style: a row per item, with the name, linked to the item's page when it has one, and a
    column per group, subgroup, filter and fact column, and the yes/no options as one column.

    Each column header carries `data-fl-sort` with its position; the script puts a sort button in it and sets
    `aria-sort` on the header it sorts by. Without the script the headers are plain text. Below 48em of block width
    each row stacks, its cells labeled by their column through `data-label`; the explicit table roles keep the
    table's semantics when the stylesheet changes its display.

    Variables: the panel's (see filtered_list.panel).
--}}
<div class="uamsweb-filtered-list__table-wrap">
    <table class="uamsweb-filtered-list__table" role="table" data-fl-list data-fl-table>
        <caption class="sr-only">{{ $heading }}</caption>
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col" role="columnheader" data-fl-sort="0">{{ $nameHeader }}</th>
                @foreach ($headers as $position => $header)
                    <th scope="col" role="columnheader" data-fl-sort="{{ $position + 1 }}">{{ $header['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody role="rowgroup">
            @foreach ($cards as $card)
                @php($item = $card['item'])
                <tr role="row" data-fl-card @foreach ($card['attributes'] as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
                    <th scope="row" role="rowheader" data-label="{{ $nameHeader }}">
                        @if ($item->url !== '')
                            <a href="{{ $item->url }}">{{ $item->displayName() }}</a>
                        @else
                            {{ $item->displayName() }}
                        @endif
                    </th>
                    @foreach ($headers as $position => $header)
                        <td role="cell" data-label="{{ $header['label'] }}">{{ $card['cells'][$position] }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
