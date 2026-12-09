@extends('layouts.app')

@section('meta_title', 'Profile & Documents - ' . __('messages.brand'))

@section('content')
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        {{-- Profile Form --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h1 class="text-xl font-bold text-slate-900">Account Profile</h1>
            <form method="POST" action="{{ route('account.profile.update') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" dir="ltr" required class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Preferred Language</label>
                    <select name="preferred_locale" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="en" @selected($user->preferred_locale === 'en')>English</option>
                        <option value="ar" @selected($user->preferred_locale === 'ar')>العربية</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm">
                        Save Profile
                    </button>
                </div>
            </form>
        </div>

        {{-- Secure Document Upload --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-5">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Driving Licence & Passport</h2>
                <p class="text-xs text-slate-500 mt-1">Stored securely on private storage. Only you and authorized staff can view these files.</p>
            </div>

            <form method="POST" action="{{ route('account.documents.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Document Type</label>
                    <select name="type" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="licence">Driving Licence</option>
                        <option value="passport">Passport / ID</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Expiry Date</label>
                    <input type="date" name="expiry_date" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">File (PDF, JPG, PNG)</label>
                    <input type="file" name="file" required class="w-full text-xs text-slate-600">
                    @error('file') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm">
                        Upload
                    </button>
                </div>
            </form>

            @if ($user->documents->isNotEmpty())
                <div class="divide-y divide-slate-100 border-t border-slate-100 pt-2">
                    @foreach ($user->documents as $doc)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-4 text-sm">
                            <div>
                                <span class="font-semibold capitalize text-slate-900">{{ $doc->type }}</span>
                                @if ($doc->expiry_date)
                                    <span class="text-xs text-slate-500 ml-2">Expires: {{ $doc->expiry_date->format('d M Y') }}</span>
                                @endif
                                <span class="ml-2 px-2 py-0.5 rounded-full text-xs {{ $doc->verified ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $doc->verified ? 'Verified' : 'Pending Review' }}
                                </span>
                            </div>
                            <div class="flex items-center gap-3 text-xs">
                                <a href="{{ route('account.documents.download', $doc) }}" class="text-amber-600 font-semibold hover:underline">View</a>
                                <form method="POST" action="{{ route('account.documents.destroy', $doc) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
