@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Your center performance at a glance')
@section('content')
<x-dashboard-kpis :stats="$stats" />
@endsection
