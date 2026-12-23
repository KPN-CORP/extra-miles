<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DecryptsRouteId;
use App\Http\Requests\BannerRequest;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BannerController extends Controller
{
    use DecryptsRouteId;

    private const FOLDER = 'assets/images/banners';

    public function index()
    {
        return view('pages.admin.banners.index', [
            'parentLink' => 'Dashboard',
            'link' => 'Banner',
            'banners' => Banner::ordered()->get(),
            'maxUploads' => BannerRequest::MAX_UPLOADS,
        ]);
    }

    /**
     * One banner per uploaded image, appended after the current last slide in
     * the order they were picked. The file name becomes the title; admins can
     * rename it afterwards.
     */
    public function store(BannerRequest $request)
    {
        $data = $request->validated();
        $next = (int) Banner::max('sort_order') + 1;

        DB::transaction(function () use ($data, $next) {
            foreach ($data['images'] as $file) {
                Banner::create([
                    'title' => Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 150, ''),
                    'image' => $this->storeImage($file),
                    'link_url' => $data['link_url'] ?? null,
                    'sort_order' => $next++,
                    'is_visible' => $data['is_visible'],
                    'created_by' => Auth::id(),
                ]);
            }
        });

        return redirect()->back()->with('success', __(':count banner(s) uploaded.', ['count' => count($data['images'])]));
    }

    public function update(BannerRequest $request, string $encryptedId)
    {
        $banner = Banner::findOrFail($this->decryptId($encryptedId));
        $data = $request->safe()->only(['title', 'link_url', 'sort_order', 'is_visible']);
        $oldImage = null;

        if ($request->hasFile('image')) {
            $oldImage = $banner->image;
            $data['image'] = $this->storeImage($request->file('image'));
        }

        $banner->update($data + ['updated_by' => Auth::id()]);

        // Only after the row points at the new file, so a failed update never
        // leaves a banner without its image.
        if ($oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->back()->with('success', __('Banner updated.'));
    }

    /**
     * Saves the whole carousel order at once, from the arrange dialog: the
     * position in `ids` becomes sort_order 1..n. The list must name every
     * banner exactly once, so a banner added or deleted in another tab since
     * the page loaded cannot end up with a stale position.
     */
    public function reorder(Request $request)
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'string'],
        ]);

        $ids = array_map(fn (string $encryptedId) => $this->decryptId($encryptedId), $request->input('ids'));
        $existing = Banner::pluck('id')->all();

        if (count($ids) !== count(array_unique($ids))
            || array_diff($existing, $ids)
            || array_diff($ids, $existing)) {
            return redirect()->back()->with('error', __('The banner list changed while you were arranging it. Reload the page and try again.'));
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $id) {
                Banner::whereKey($id)->update([
                    'sort_order' => $position + 1,
                    'updated_by' => Auth::id(),
                ]);
            }
        });

        return redirect()->back()->with('success', __('Banner order saved.'));
    }

    public function toggle(string $encryptedId)
    {
        $banner = Banner::findOrFail($this->decryptId($encryptedId));

        $banner->update([
            'is_visible' => ! $banner->is_visible,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', $banner->is_visible ? __('Banner is now shown.') : __('Banner is now hidden.'));
    }

    public function destroy(string $encryptedId)
    {
        $banner = Banner::findOrFail($this->decryptId($encryptedId));

        $banner->delete();
        Storage::disk('public')->delete($banner->image);

        return redirect()->back()->with('success', __('Banner deleted.'));
    }

    private function storeImage(UploadedFile $file): string
    {
        $fileName = 'banner_'.time().'_'.uniqid().'.'.$file->extension();

        return $file->storeAs(self::FOLDER, $fileName, 'public');
    }
}
