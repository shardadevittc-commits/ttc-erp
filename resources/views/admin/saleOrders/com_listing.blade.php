@extends('layouts.app')

@section('title', 'Add Sale Order')

@section('content')

<style>
    .sale-order-page {
        background: #f5f7fb;
        padding: 20px;
        font-family: 'Inter', sans-serif;
        color: #0f172a;
    }

    .page-title {
        font-size: 36px;
        font-weight: 800;
        margin-bottom: 5px;
        color: #0f172a;
    }

    .page-subtitle {
        color: #64748b;
        font-size: 15px;
    }

    .sale-card {
        background: #fff;
        border-radius: 16px;
        padding: 25px;
        border: 1px solid #eef2f7;
        box-shadow: 0 2px 12px rgba(15,23,42,.05);
        margin-bottom: 22px;
    }

    .section-title {
        font-size: 19px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 22px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .section-title i {
        color: #0d6efd;
        font-size: 21px;
    }

    .form-label {
        font-size: 14px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 8px;
    }

    .form-control,
    .custom-select {
        height: 48px;
        border: 1px solid #dbe2ea;
        border-radius: 10px;
        font-size: 14px;
        color: #334155;
        box-shadow: none !important;
    }

    textarea.form-control {
        height: 100px;
        resize: none;
    }

    .form-control:focus,
    .custom-select:focus {
        border-color: #0d6efd;
    }

    .required {
        color: #ef4444;
    }

    .stats-card {
        background: #fff;
        border-radius: 14px;
        padding: 20px;
        border: 1px solid #eef2f7;
        box-shadow: 0 2px 12px rgba(15,23,42,.04);
        height: 100%;
    }

    .stats-icon {
        width: 55px;
        height: 55px;
        border-radius: 14px;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 25px;
        margin-right: 15px;
    }

    .icon-blue {
        background: #eef5ff;
        color: #0d6efd;
    }

    .icon-green {
        background: #ecfdf3;
        color: #16a34a;
    }

    .icon-orange {
        background: #fff7ed;
        color: #f59e0b;
    }

    .icon-purple {
        background: #f5f3ff;
        color: #8b5cf6;
    }

    .stats-title {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 5px;
    }

    .stats-value {
        color: #0f172a;
        font-size: 25px;
        font-weight: 800;
    }

    .product-table {
        border: 1px solid #eef2f7;
        border-radius: 12px;
        overflow: hidden;
    }

    .product-table table {
        margin-bottom: 0;
    }

    .product-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 13px;
        font-weight: 700;
        padding: 15px 12px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .product-table tbody td {
        padding: 12px;
        vertical-align: middle;
        font-size: 13px;
        border-color: #eef2f7;
    }

    .product-table .form-control,
    .product-table .custom-select {
        height: 40px;
        min-width: 100px;
    }

    .btn-primary-custom {
        background: #0d6efd;
        color: #fff;
        border: none;
        border-radius: 9px;
        padding: 11px 22px;
        font-weight: 600;
    }

    .btn-primary-custom:hover {
        background: #0b5ed7;
        color: #fff;
    }

    .btn-light-custom {
        background: #fff;
        border: 1px solid #dbe2ea;
        color: #334155;
        border-radius: 9px;
        padding: 11px 22px;
        font-weight: 600;
    }

    .btn-add {
        background: #eef5ff;
        color: #0d6efd;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-remove {
        background: #fff1f2;
        color: #ef4444;
        border: none;
        border-radius: 8px;
        width: 34px;
        height: 34px;
    }

    .summary-box {
        background: #f8fafc;
        border-radius: 12px;
        padding: 20px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        font-size: 14px;
        color: #475569;
    }

    .summary-total {
        border-top: 1px solid #dbe2ea;
        margin-top: 10px;
        padding-top: 15px;
        font-size: 19px;
        font-weight: 800;
        color: #0d6efd;
    }

    .card-footer-custom {
        border-top: 1px solid #eef2f7;
        padding-top: 20px;
        margin-top: 20px;
    }

    @media(max-width: 767px) {
        .sale-order-page {
            padding: 12px;
        }

        .page-title {
            font-size: 27px;
        }

        .sale-card {
            padding: 17px;
        }

        .stats-value {
            font-size: 21px;
        }
    }
</style>

<div class="container-fluid sale-order-page">

    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

        <div>
            <h1 class="page-title">Add Sale Order</h1>
            <p class="page-subtitle">
                Create and manage customer sale orders
            </p>
        </div>

        <div class="mt-3 mt-md-0">
            <a href="#" class="btn btn-light-custom">
                <i class="bi bi-arrow-left mr-2"></i>
                Back to List
            </a>
        </div>

    </div>


    <!-- STATISTICS -->
    <div class="row">

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="stats-icon icon-blue">
                        <i class="bi bi-cart-check"></i>
                    </div>
                    <div>
                        <div class="stats-title">Total Orders</div>
                        <div class="stats-value">1,250</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="stats-icon icon-green">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div>
                        <div class="stats-title">Completed Orders</div>
                        <div class="stats-value">980</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="stats-icon icon-orange">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <div class="stats-title">Pending Orders</div>
                        <div class="stats-value">170</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="stats-icon icon-purple">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div>
                        <div class="stats-title">This Month</div>
                        <div class="stats-value">100</div>
                    </div>
                </div>
            </div>
        </div>

    </div>


    <!-- CUSTOMER DETAILS -->
    <div class="sale-card">

        <h5 class="section-title">
            <i class="bi bi-person-circle"></i>
            Customer Information
        </h5>

        <div class="row">

            <div class="col-lg-4 col-md-6 mb-3">
                <label class="form-label">
                    Customer Name <span class="required">*</span>
                </label>
                <select class="custom-select">
                    <option value="">Select Customer</option>
                    <option>ABC Steel Industries</option>
                    <option>Shree Enterprises</option>
                    <option>National Steel Company</option>
                </select>
            </div>

            <div class="col-lg-4 col-md-6 mb-3">
                <label class="form-label">Customer Code</label>
                <input type="text" class="form-control"
                       placeholder="Enter customer code">
            </div>

            <div class="col-lg-4 col-md-6 mb-3">
                <label class="form-label">Contact Person</label>
                <input type="text" class="form-control"
                       placeholder="Enter contact person">
            </div>

            <div class="col-lg-4 col-md-6 mb-3">
                <label class="form-label">Mobile Number</label>
                <input type="text" class="form-control"
                       placeholder="Enter mobile number">
            </div>

            <div class="col-lg-4 col-md-6 mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" class="form-control"
                       placeholder="Enter email address">
            </div>

            <div class="col-lg-4 col-md-6 mb-3">
                <label class="form-label">Billing Address</label>
                <input type="text" class="form-control"
                       placeholder="Enter billing address">
            </div>

        </div>

    </div>


    <!-- SALE ORDER DETAILS -->
    <div class="sale-card">

        <h5 class="section-title">
            <i class="bi bi-receipt"></i>
            Sale Order Details
        </h5>

        <div class="row">

            <div class="col-lg-3 col-md-6 mb-3">
                <label class="form-label">Sale Order Number <span class="required">*</span></label>
                <input type="text" class="form-control"
                       placeholder="SO-0001">
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <label class="form-label">Purchase Order Number</label>
                <input type="text" class="form-control"
                       placeholder="Enter PO number">
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <label class="form-label">Order Date <span class="required">*</span></label>
                <input type="date" class="form-control">
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <label class="form-label">Delivery Date</label>
                <input type="date" class="form-control">
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <label class="form-label">Payment Terms</label>
                <select class="custom-select">
                    <option>Select Payment Terms</option>
                    <option>Advance Payment</option>
                    <option>15 Days</option>
                    <option>30 Days</option>
                    <option>45 Days</option>
                </select>
            </div>

            <div class="col-lg-3 col-md-6 mb-3">
                <label class="form-label">Order Status</label>
                <select class="custom-select">
                    <option>Pending</option>
                    <option>Approved</option>
                    <option>Completed</option>
                </select>
            </div>

            <div class="col-lg-6 col-md-12 mb-3">
                <label class="form-label">Remarks</label>
                <input type="text" class="form-control"
                       placeholder="Enter order remarks">
            </div>

        </div>

    </div>


    <!-- PRODUCT DETAILS -->
    <div class="sale-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

            <h5 class="section-title mb-0">
                <i class="bi bi-box-seam"></i>
                Product Information
            </h5>

            <button type="button" class="btn-add mt-2">
                <i class="bi bi-plus-lg mr-1"></i>
                Add Product
            </button>

        </div>

        <div class="product-table table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Product Name</th>
                        <th>Grade</th>
                        <th>Size</th>
                        <th>Heat No.</th>
                        <th>Quantity</th>
                        <th>Unit</th>
                        <th>Rate</th>
                        <th>Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <tr>
                        <td>1</td>

                        <td>
                            <select class="custom-select">
                                <option>Select Product</option>
                                <option>MS Steel</option>
                                <option>Stainless Steel</option>
                                <option>Alloy Steel</option>
                            </select>
                        </td>

                        <td>
                            <select class="custom-select">
                                <option>Select Grade</option>
                                <option>IS 2062</option>
                                <option>EN8</option>
                                <option>SS304</option>
                            </select>
                        </td>

                        <td>
                            <input type="text" class="form-control"
                                   placeholder="Size">
                        </td>

                        <td>
                            <input type="text" class="form-control"
                                   placeholder="Heat No.">
                        </td>

                        <td>
                            <input type="number" class="form-control"
                                   placeholder="Qty">
                        </td>

                        <td>
                            <select class="custom-select">
                                <option>KG</option>
                                <option>MT</option>
                                <option>PCS</option>
                            </select>
                        </td>

                        <td>
                            <input type="number" class="form-control"
                                   placeholder="Rate">
                        </td>

                        <td>
                            <input type="text" class="form-control"
                                   value="0.00" readonly>
                        </td>

                        <td>
                            <button type="button" class="btn-remove">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </div>


    <!-- ORDER SUMMARY -->
    <div class="sale-card">

        <h5 class="section-title">
            <i class="bi bi-calculator"></i>
            Order Summary
        </h5>

        <div class="row">

            <div class="col-lg-6 mb-3">

                <label class="form-label">Additional Notes</label>

                <textarea class="form-control"
                          placeholder="Enter additional notes..."></textarea>

            </div>

            <div class="col-lg-6">

                <div class="summary-box">

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong>₹ 0.00</strong>
                    </div>

                    <div class="summary-row">
                        <span>Discount</span>
                        <strong>₹ 0.00</strong>
                    </div>

                    <div class="summary-row">
                        <span>GST (18%)</span>
                        <strong>₹ 0.00</strong>
                    </div>

                    <div class="summary-row">
                        <span>Other Charges</span>
                        <strong>₹ 0.00</strong>
                    </div>

                    <div class="summary-row summary-total">
                        <span>Grand Total</span>
                        <span>₹ 0.00</span>
                    </div>

                </div>

            </div>

        </div>


        <!-- BUTTONS -->
        <div class="card-footer-custom d-flex justify-content-end flex-wrap">

            <button type="button" class="btn-light-custom mr-2 mb-2">
                <i class="bi bi-x-circle mr-1"></i>
                Cancel
            </button>

            <button type="button" class="btn-light-custom mr-2 mb-2">
                <i class="bi bi-file-earmark mr-1"></i>
                Save as Draft
            </button>

            <button type="button" class="btn-primary-custom mb-2">
                <i class="bi bi-check-circle mr-1"></i>
                Save Sale Order
            </button>

        </div>

    </div>

</div>

@endsection
