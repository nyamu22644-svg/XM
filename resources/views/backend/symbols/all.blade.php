@extends('backend.symbol_groups.index')

@section('title')
    {{ __('All Symbols') }}
@endsection
@section('catalog-provider', __('Twelve Data Forex'))

@section('title-btns')
    <a href="{{route('admin.symbol-groups.index')}}"
       class="btn btn-sm btn-primary inline-flex items-center justify-center" type="button">
        {{ __('Symbol Groups') }}
    </a>
    <form method="POST" action="{{ route('admin.symbols.sync-provider-catalog') }}">
        @csrf
        <button type="submit" class="btn btn-sm inline-flex items-center justify-center bg-slate-100 text-slate-700 dark:bg-slate-700">
            {{ __('Sync Twelve Data Forex Catalog') }}
        </button>
    </form>
@endsection

@section('filters')
    <div class="flex flex-col sm:flex-row justify-between flex-wrap sm:items-center gap-3">
       
            <!-- Filter Form (GET request) -->
            <form id="filter-form" method="GET" action="{{ route('admin.symbols.index') }}" class="flex-1 w-full flex flex-col sm:flex-row sm:gap-3 gap-2">
                <div class="flex-1 input-area relative">
                    <input type="text" name="global_search" id="global_search" class="form-control h-full"
                           placeholder="Search by Symbol Name" value="{{ request('global_search') }}">
                </div>
                <div class="flex-1 input-area relative">
                    <input type="text" name="currency_group" id="currency_group" class="form-control h-full"
                           placeholder="Currency Group" value="{{ request('currency_group') }}">
                </div>
                <div class="flex-1 input-area relative">
                    <input type="text" name="currency_base" id="currency_base" class="form-control h-full"
                           placeholder="Base Currency" value="{{ request('currency_base') }}">
                </div>
                <div class="flex-1 input-area relative">
                    <input type="text" name="currency_quote" id="currency_quote" class="form-control h-full"
                           placeholder="Quote Currency" value="{{ request('currency_quote') }}">
                </div>
                
                <!-- Filter Button -->
                <div class="input-area relative">
                    <button type="submit" id="filter"
                            class="btn btn-sm inline-flex items-center justify-center min-w-max bg-slate-100 text-slate-700 dark:bg-slate-700">
                        <iconify-icon class="text-base ltr:mr-2 rtl:ml-2 font-light"
                                    icon="lucide:filter"></iconify-icon>
                        {{ __('Filter') }}
                    </button>
                </div>
                @can('symbols-export')
                <div class="input-area relative">
                    <button id="export-button" 
                            class="btn btn-sm inline-flex items-center justify-center min-w-max bg-slate-100 text-slate-700 dark:bg-slate-700 !font-normal dark:text-white">
                        <iconify-icon class="text-base ltr:mr-2 rtl:ml-2 font-light" 
                                      icon="lets-icons:export-fill"></iconify-icon>
                        {{ __('Export') }}
                    </button>
                </div>
                @endcan
            </form>
        
        
        <!-- Export Form (POST request) - Placed at the end to maintain your layout -->
       
    </div>
@endsection

@section('symbol-groups-content')
    @if (session('catalog_sync_success'))
        <div class="alert alert-success mb-4" role="status">{{ session('catalog_sync_success') }}</div>
    @endif
    @if (session('catalog_sync_error'))
        <div class="alert alert-danger mb-4" role="alert">{{ session('catalog_sync_error') }}</div>
    @endif
    <div class="card">
        <div class="card-body px-6 pt-3">
            <div class="overflow-x-auto -mx-6 mt-4">
                <div class="inline-block min-w-full align-middle">
                    <div class="overflow-hidden basicTable_wrapper">
                        <table class="min-w-full divide-y divide-slate-100 table-fixed dark:divide-slate-700"
                               id="symbolsTable">
                            <thead>
                            <tr>
                                <th scope="col" class="table-th">{{ __('Symbol') }}</th>
                                <th scope="col" class="table-th">{{ __('Currency Group') }}</th>
                                <th scope="col" class="table-th">{{ __('Base Currency') }}</th>
                                <th scope="col" class="table-th">{{ __('Quote Currency') }}</th>
                                <th scope="col" class="table-th">
                                    <div class="flex items-center">
                                        <span class="mr-2">{{ __('Enable') }}</span>
                                        <span class="toolTip onTop leading-none" data-tippy-content="Enable All Available Forex Pairs">
                                            <button type="button" id="enableAll" class="action-btn">
                                                <iconify-icon icon="lucide:check"></iconify-icon>
                                            </button>
                                        </span>
                                    </div>
                                </th>
                            </tr>
                            </thead>
                            <tbody id="symbolTableBody">
                            @forelse ($symbols as $symbol)
                                <tr>
                                    <td class="table-td"><strong>{{ $symbol->Symbol }}</strong></td>
                                    <td class="table-td">{{ $symbol->CurrencyGroup }}</td>
                                    <td class="table-td">{{ $symbol->CurrencyBase }}</td>
                                    <td class="table-td">{{ $symbol->CurrencyQuote }}</td>
                                    <td class="table-td">
                                        <div class="form-switch">
                                            <label
                                                class="relative !inline-flex h-6 w-[46px] items-center rounded-full transition-all duration-150 cursor-pointer toggle-checkbox">
                                                <input
                                                    type="checkbox"
                                                    class="sr-only peer symbol-toggle"
                                                    data-id="{{ $symbol->id }}"
                                                    @if($symbol->status) checked @endif>
                                                <span class="w-11 h-6 bg-gray-200 peer-focus:outline-none ring-0 rounded-full peer dark:bg-gray-900 peer-checked:after:translate-x-full peer-checked:after:border-white
    after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all
    dark:border-gray-600 peer-checked:bg-black-500"></span>
                                            </label>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="table-td text-center">
                                        {{ __('No provider catalog loaded. Sync the Twelve Data forex catalog to continue.') }}
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>

                        </table>
                        <div id="paginationLinks">
                            <div class="pagination-container mt-4 ml-4">
                                Showing <span id="paginationInfo">{{ $symbols->firstItem() ?? 0 }} to {{ $symbols->lastItem() ?? 0 }} of {{ $symbols->total() }}</span>
                                forex pairs

                                {{ $symbols->appends(request()->query())->links() }}
                            </div>
                        </div>


                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body relative px-6 pt-3">
    <div id="processingIndicator" class="text-center" style="display: none;">
        <iconify-icon class="spining-icon text-5xl dark:text-slate-100" icon="lucide:loader"></iconify-icon>
    </div>
</div>
@endsection

@section('script')
    <script>
        $(document).ready(function () {
            // Filter toggle functionality
            $('.filter-toggle-btn').click(function() {
                const $content = $('#filters_div');
                
                if ($content.hasClass('hidden')) {
                    $content.removeClass('hidden').slideDown();
                } else {
                    $content.slideUp(function() {
                        $content.addClass('hidden');
                    });
                }
            });

            $("#filter-form").submit(function (event) {
                event.preventDefault();
                fetchSymbols();
               
            });
            $('#export-button').click(function() {
        const btn = $(this);
        btn.prop('disabled', true);
        btn.html('<iconify-icon class="animate-spin" icon="lucide:loader"></iconify-icon> Exporting...');
        
        // Get current filter values
        const filters = {
            global_search: $('#global_search').val(),
            currency_group: $('#currency_group').val(),
            currency_base: $('#currency_base').val(),
            currency_quote: $('#currency_quote').val(),
            status: $('#status').val(),
            _token: '{{ csrf_token() }}'
        };
        
        // Submit via AJAX
        $.ajax({
            url: '{{ route("admin.symbols.export") }}',
            type: 'POST',
            data: filters,
            xhrFields: {
                responseType: 'blob'
            },
            success: function(response) {
                // Create download link
                const url = window.URL.createObjectURL(response);
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', 'filtered_symbols.xlsx');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Reset button
                btn.prop('disabled', false);
                btn.html('<iconify-icon class="text-base ltr:mr-2 rtl:ml-2 font-light" icon="lets-icons:export-fill"></iconify-icon> {{ __("Export") }}');
            },
            error: function(xhr) {
                console.error('Export failed:', xhr.responseText);
                tNotify('error', 'Export failed. Please try again.');
                btn.prop('disabled', false);
                btn.html('<iconify-icon class="text-base ltr:mr-2 rtl:ml-2 font-light" icon="lets-icons:export-fill"></iconify-icon> {{ __("Export") }}');
            }
        });
    });
      const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('global_search') || urlParams.has('currency_group') || urlParams.has('currency_base') || urlParams.has('currency_quote') || urlParams.has('status')) {
        const $filtersDiv = $('#filters_div');
        if ($filtersDiv.hasClass('hidden')) {
            $filtersDiv.removeClass('hidden').show(); // Use .show() for instant visibility or .slideDown() for an animated effect
        }
    }
           function fetchSymbols(page = 1) {
    // Show the loading indicator
    $('#processingIndicator').show();

    var formData = $("#filter-form").serialize();
    $.ajax({
        url: "{{ route('admin.symbols.index') }}?page=" + page,
        type: "GET",
        data: formData,
        success: function(response) {
            $("#symbolTableBody").html(response.table);
            $("#paginationLinks").html(response.pagination);
        },
        error: function(xhr, status, error) {
            tNotify('warning', "Error fetching symbols.");
            console.error("Error:", error);
        },
        complete: function() {
            // Hide the loading indicator when the request is complete
            $('#processingIndicator').hide();
        }
    });
}
 $('#global_search, #currency_group, #currency_base, #currency_quote').on('keyup', function(e) {
                // Prevent form submission on 'Enter' keypress
                if (e.which === 13) {
                    e.preventDefault();
                    return false;
                }
                fetchSymbols();
            });
            // Handle pagination click event dynamically
            $('body').on('click', '.pagination a', function (event) {
                event.preventDefault();
                var page = $(this).attr('href').split('page=')[1]; // Get the clicked page number
                fetchSymbols(page); // Load the filtered page via AJAX
            });


 // Handle toggle changes for provider instruments
$('body').on('change', '.symbol-toggle', function () {
    var checkbox = $(this);
    var symbolId = $(this).data("id");
    var newState = $(this).is(":checked") ? 1 : 0;
     updateSymbolStatus(symbolId, newState, checkbox);
});

// Function to update symbol status
function updateSymbolStatus(symbolId, status, checkbox) {
    $.ajax({
        url: "{{ route('admin.symbols.updateStatus') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            id: symbolId,
            status: status
        },
        success: function (response) {
            if (response.success) {
                tNotify('success', response.message);
                if (status === 0) {
                    // Refresh the table to show updated state
                    fetchSymbols();
                }
            } else {
                tNotify('warning', response.message);
                if (checkbox) {
                    checkbox.prop("checked", !status); // Revert toggle
                }
            }
        },
        error: function (xhr, status, error) {
            tNotify('warning', "Error updating symbol status.");
            console.error("Error:", error);
            if (checkbox) {
                checkbox.prop("checked", !status); // Revert toggle
            }
        }
    });
}
            $('#filter').click(function () {
                table.draw();
            });
            $('#filter-form').on('keypress', function(e) {
                if (e.which === 13) { // 13 is the Enter key code
                    e.preventDefault(); // Prevent form submission
                    table.draw(); // Trigger filtering only
                    return false;
                }
            });

            // Handle Enable All Click
            $("#enableAll").click(function () {
                $.ajax({
                    url: "{{ route('admin.symbols.enableAll') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function (response) {
                        if (response.success) {
                            tNotify('success', response.message);
                            fetchSymbols(); // Refresh table
                        } else {
                            tNotify('warning', response.message);
                        }
                    },
                    error: function (xhr, status, error) {
                        tNotify('warning', "Error enabling all symbols.");
                        console.error("Error:", error);
                    }
                });
            });
        });
    </script>
@endsection
