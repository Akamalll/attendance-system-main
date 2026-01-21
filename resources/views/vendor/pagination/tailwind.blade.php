
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="my-0 flex justify-center">
        <ul class="flex flex-wrap items-center gap-1.5 rounded border border-blue-100 bg-white px-3 py-2 text-sm font-semibold text-blue-600">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li>
                    <span class="inline-flex items-center justify-center rounded border border-blue-50 bg-white px-3 py-1.5 text-blue-300">
                        @lang('pagination.previous')
                    </span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                       class="inline-flex items-center justify-center rounded border border-blue-100 bg-white px-3 py-1.5 text-blue-600 transition hover:border-blue-200 hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1">
                        @lang('pagination.previous')
                    </a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li>
                        <span class="inline-flex items-center justify-center rounded border border-transparent px-3 py-1.5 text-blue-300">{{ $element }}</span>
                    </li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li>
                                <span class="inline-flex items-center justify-center rounded border border-blue-700 bg-blue-700 px-3 py-1.5 text-white">{{ $page }}</span>
                            </li>
                        @else
                            <li>
                                <a href="{{ $url }}" class="inline-flex items-center justify-center rounded border border-blue-100 bg-white px-3 py-1.5 text-blue-600 transition hover:border-blue-200 hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                       class="inline-flex items-center justify-center rounded border border-blue-100 bg-white px-3 py-1.5 text-blue-600 transition hover:border-blue-200 hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1">
                        @lang('pagination.next')
                    </a>
                </li>
            @else
                <li>
                    <span class="inline-flex items-center justify-center rounded border border-blue-50 bg-white px-3 py-1.5 text-blue-300">
                        @lang('pagination.next')
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
