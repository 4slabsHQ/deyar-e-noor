@extends('layouts.app')

@section('title', 'Hajj Registration')
@section('page-title', 'Hajj Registration')

@section('content')
    <x-admin.index-page
        title="Hajj Registration"
        card-title="All Registrations"
        :create-route="route('admin.pilgrims.create')"
        create-label="New Registration"
        create-permission="pilgrims.create"
    >
        <table
            data-datatable
            data-server-side="true"
            data-ajax-url="{{ route('admin.pilgrims.data') }}"
            data-empty-message="No registrations yet."
            class="display"
            style="width:100%"
        >
            <thead>
                <tr>
                    <th class="no-sort">Photo</th>
                    <th>Family Code</th>
                    <th>Full Name</th>
                    <th>Passport</th>
                    <th>Company</th>
                    <th>Package</th>
                    <th>POD</th>
                    <th>Hajj Year</th>
                    <th>Entered By</th>
                    <th class="no-sort">Action</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </x-admin.index-page>

    @include('admin.pilgrims._delete-modal')
@endsection

@push('scripts')
    <script src="{{ asset('js/pilgrim-delete.js') }}?v=3"></script>
@endpush
