@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('subtitle', 'Overview of orders, reports, and revenue')
@section('content')
<x-dashboard-kpis :stats="$stats" />
@endsection
