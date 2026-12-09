<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Enums\UserRole;
use App\Models\CustomerDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerAccountController extends Controller
{
    public function bookings(Request $request): View
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['car.brand', 'pickupLocation', 'dropLocation'])
            ->latest()
            ->paginate(10);

        return view('account.bookings', compact('bookings'));
    }

    public function profile(Request $request): View
    {
        $user = $request->user()->load('documents');

        return view('account.profile', compact('user'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'preferred_locale' => ['required', 'in:'.implode(',', Locale::values())],
        ]);

        $request->user()->update($validated);
        $request->session()->put('locale', $validated['preferred_locale']);

        return back()->with('status', 'Profile updated.');
    }

    public function uploadDocument(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:licence,passport,other'],
            'expiry_date' => ['nullable', 'date', 'after:today'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->file('file')->store(
            'customer-documents/'.$request->user()->id,
            'local'
        );

        $request->user()->documents()->create([
            'type' => $validated['type'],
            'file_path' => $path,
            'expiry_date' => $validated['expiry_date'] ?? null,
            'verified' => false,
        ]);

        return back()->with('status', 'Document uploaded securely.');
    }

    public function downloadDocument(Request $request, CustomerDocument $document): StreamedResponse
    {
        $user = $request->user();
        $isAuthorized = $document->user_id === $user->id
            || $user->hasAnyRole(UserRole::staffRoles());

        abort_unless($isAuthorized, 403);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path);
    }

    public function deleteDocument(Request $request, CustomerDocument $document): RedirectResponse
    {
        abort_unless($document->user_id === $request->user()->id, 403);

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('status', 'Document removed.');
    }
}
