@extends('layouts.auth')
@section('content')
<div class="flex min-h-screen">
  <div class="relative hidden w-1/2 overflow-hidden bg-gradient-to-br from-primary-700 via-primary-600 to-primary-900 lg:flex lg:flex-col lg:justify-between lg:p-12">
    <div class="absolute inset-0 opacity-10">
      <svg class="h-full w-full" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse">
            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="white" stroke-width="1"/>
          </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#grid)"/>
      </svg>
    </div>
    <div class="relative">
      <div class="flex items-center gap-3">
        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/20 backdrop-blur-sm">
          <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
          </svg>
        </div>
        <span class="text-2xl font-semibold text-white">mediyara</span>
      </div>
    </div>
    <div class="relative max-w-md">
      <h2 class="text-3xl font-bold leading-tight text-white">Your lab operations, simplified.</h2>
      <p class="mt-4 text-lg text-primary-100">Manage bookings, track reports, and grow your collection center — all in one professional portal.</p>
      <ul class="mt-8 space-y-3 text-primary-100">
        <li class="flex items-center gap-2">
          <svg class="h-5 w-5 text-primary-300" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
          Real-time order tracking
        </li>
        <li class="flex items-center gap-2">
          <svg class="h-5 w-5 text-primary-300" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
          Complete test catalog
        </li>
        <li class="flex items-center gap-2">
          <svg class="h-5 w-5 text-primary-300" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
          Revenue insights at a glance
        </li>
      </ul>
    </div>
    <p class="relative text-sm text-primary-200/80">&copy; {{ date('Y') }} mediyara. All rights reserved.</p>
  </div>

  <div class="flex w-full flex-col justify-center bg-slate-50 px-6 py-12 lg:w-1/2 lg:px-16">
    <div class="mx-auto w-full max-w-md">
      <div class="mb-8 lg:hidden">
        <div class="flex items-center gap-2">
          <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-600">
            <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
            </svg>
          </div>
          <span class="text-xl font-semibold text-slate-900">mediyara</span>
        </div>
      </div>

      <div class="card card-body">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Welcome back</h1>
        <p class="mt-1 text-sm text-slate-500">Sign in to your Lab Partner account</p>

        <div class="mt-6">
          @include('layouts.partials.flash')
        </div>

        <form method="POST" action="{{ route('login') }}" class="auth-form mt-6 space-y-5">
          @csrf
          <div>
            <label class="form-label" for="email">Email address</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus placeholder="you@example.com">
          </div>
          <div>
            <label class="form-label" for="password">Password</label>
            <input type="password" name="password" id="password" required placeholder="Enter your password">
          </div>
          <div class="flex items-center gap-2">
            <input type="checkbox" name="remember" id="remember" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
            <label for="remember" class="text-sm text-slate-600">Remember me for 30 days</label>
          </div>
          <button type="submit" class="btn-primary w-full py-3">
            Sign in
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
