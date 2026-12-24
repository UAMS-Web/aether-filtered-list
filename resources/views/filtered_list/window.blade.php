{{--
    An item's description and page link, shown inline without the script and in a details window with it. Used by
    the cards and compact list styles.
    Variables: $item, $dialog (the window's id), $details (whether the item has a description or a page link).
--}}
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
