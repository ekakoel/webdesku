<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRelatedLinkRequest;
use App\Http\Requests\UpdateRelatedLinkRequest;
use App\Models\RelatedLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RelatedLinkController extends Controller
{
    public function index(): View
    {
        return view('admin.related-links.index', [
            'items' => RelatedLink::query()->ordered()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.related-links.create', ['item' => new RelatedLink]);
    }

    public function store(StoreRelatedLinkRequest $request): RedirectResponse
    {
        RelatedLink::query()->create($request->linkData());

        return redirect()->route('admin.related-links.index')->with('status', 'Tautan berhasil ditambahkan.');
    }

    public function edit(RelatedLink $relatedLink): View
    {
        return view('admin.related-links.edit', ['item' => $relatedLink]);
    }

    public function update(UpdateRelatedLinkRequest $request, RelatedLink $relatedLink): RedirectResponse
    {
        $relatedLink->update($request->linkData());

        return redirect()->route('admin.related-links.index')->with('status', 'Tautan berhasil diperbarui.');
    }

    public function destroy(RelatedLink $relatedLink): RedirectResponse
    {
        $relatedLink->delete();

        return redirect()->route('admin.related-links.index')->with('status', 'Tautan berhasil dihapus.');
    }
}
