
@forelse ($listing->items() as $row)
    <tr>

        <td>
        #{{ $row->id }}
        {{ _d($row->created_at) ?? '-' }}
            {{-- <a href="{{ route('saleOrders.view', ['id' => $row->id]) }}"
               class="fw-medium">
                #{{ $row->id }}
            </a> --}}
        </td>

        <td>
            {{ isset($row->dispatched_qty) && $row->dispatched_qty ? _d($row->updated_at) : '-' }}
        </td>

        <td>
            {{ $row->saleOrder->customer?->company_name ?: '-' }}
        </td>

        <td>
            {{ $row->product?->product_name ?? '-' }}
        </td>

        <td>
            {{ $row->size?->size_name . " / " . $row->grade?->grade_name}}
        </td>

        {{-- <td>
            {{ isset($row->order_qty) && $row->order_qty ? _rz($row->order_qty) : '---' }}
        </td> --}}

        <td>@php
                $orderedQty = (float) ($row->item_qty ?? 0);
                $quantityUnit = (int) $row->qty_type === \App\Models\SaleOrderItem::QTY_KGS
                    ? 'KG'
                    : 'Tons';
            @endphp

            {{ _rz($orderedQty) . ' ' . $quantityUnit }}
        </td>

        <td>
             {{ _rz($row->dispatched_qty ?? 0) . ' ' . ((int) $row->qty_type === \App\Models\SaleOrderItem::QTY_KGS ? 'KG' : 'Tons') }}
        </td>
        {{-- <td>
             {{ _rz($row->dispatched_qty ?? 0) . ' ' . ((int) $row->qty_type === \App\Models\SaleOrderItem::QTY_KGS ? 'KG' : 'Tons') }}
        </td> --}}

    </tr>

@empty

    <tr>
        <td colspan="11" class="text-center py-3">
            No sale orders found.
        </td>
    </tr>

@endforelse
