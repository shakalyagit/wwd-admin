<?php

namespace App\Http\Controllers;

use App\Helpers\InsightImages;
use App\Models\InsightArticle;
use App\Models\InsightAuthor;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * WWD Insights authors (and, from Phase 2, expert reviewers): real, named people with a photo, job title and short
 * bio. Public at /insights/author/{slug}. Credentials hold only qualifications that can be checked.
 */
class InsightAuthorController extends Controller
{
    public function insight_authors()
    {
        try {
            $authors = InsightAuthor::with('photo')->orderBy('name')->get();
        } catch (\Throwable $e) {
            return view('insights.missing');
        }
        $counts = InsightArticle::selectRaw("author_id, COUNT(*) as total, SUM(status IN ('scheduled','published') AND published_at <= ?) as live", [now()])
            ->groupBy('author_id')->get()->keyBy('author_id');

        return view('insights.authors', compact('authors', 'counts'));
    }

    public function insight_author_create()
    {
        $author = new InsightAuthor(['is_active' => true]);

        return view('insights.author_form', $this->form_data($author));
    }

    public function insight_author_store(Request $request)
    {
        $author = new InsightAuthor();

        return $this->save($request, $author, 'added');
    }

    public function edit_insight_author($id)
    {
        $author = InsightAuthor::with('photo')->findOrFail($this->decrypt_id($id));

        return view('insights.author_form', $this->form_data($author));
    }

    public function edit_insight_author_action(Request $request, $id)
    {
        $author = InsightAuthor::with('photo')->findOrFail($this->decrypt_id($id));

        return $this->save($request, $author, 'saved');
    }

    public function delete_insight_author($id)
    {
        $author = InsightAuthor::with('photo')->findOrFail($this->decrypt_id($id));
        if (InsightArticle::where('author_id', $author->author_id)->orWhere('reviewer_id', $author->author_id)->exists()) {
            return redirect()->back()->with('error', $author->name . ' has articles, so the profile can\'t be deleted. Switch it off instead.');
        }
        $photo = $author->photo;
        $author->delete();
        InsightImages::delete($photo);

        return redirect()->route('insight_authors')->with('success', $author->name . '\'s profile deleted.');
    }

    private function save(Request $request, InsightAuthor $author, string $done)
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name')))]);
        $request->validate([
            'name'         => 'required|string|max:90',
            'slug'         => ['required', 'string', 'max:100', Rule::unique('insight_authors', 'slug')->ignore($author->author_id, 'author_id')],
            'job_title'    => 'nullable|string|max:120',
            'bio'          => 'nullable|string|max:1500',
            'photo'        => InsightImages::rules(),
            'website_url'  => 'nullable|url:http,https|max:300',
            'linkedin_url' => ['nullable', 'url:https', 'max:300', 'regex:#^https://([a-z]{2,3}\.)?linkedin\.com/#i'],
            'other_links'  => 'nullable|string|max:1500',
            'credentials'  => 'nullable|string|max:255',
            'user_id'      => 'nullable|integer|exists:users,id',
            'is_active'    => 'nullable|in:1',
        ], array_merge([
            'name.required'      => 'Enter the author\'s name.',
            'slug.unique'        => 'Another author already uses this web address.',
            'website_url.url'    => 'Enter a full web address starting with https://',
            'linkedin_url.url'   => 'Enter the full LinkedIn address, starting with https://',
            'linkedin_url.regex' => 'Enter a LinkedIn profile address (https://www.linkedin.com/in/…).',
        ], InsightImages::messages('photo')));

        $links = collect(preg_split('/\R/', (string) $request->input('other_links')))
            ->map(fn ($line) => trim($line))->filter()
            ->filter(fn ($line) => filter_var($line, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $line))
            ->take(5)->implode("\n");
        $clean = fn ($field) => trim((string) $request->input($field)) ?: null;
        $data = [
            'name'         => trim($request->input('name')),
            'slug'         => $request->input('slug'),
            'job_title'    => $clean('job_title'),
            'bio'          => $clean('bio'),
            'website_url'  => $clean('website_url'),
            'linkedin_url' => $clean('linkedin_url'),
            'other_links'  => $links ?: null,
            'credentials'  => $clean('credentials'),
            'user_id'      => $request->input('user_id') ?: null,
            'is_active'    => $request->boolean('is_active'),
            'updated_by'   => Auth::id(),
        ];

        $old_photo = $author->photo;
        try {
            if ($request->hasFile('photo')) {
                $data['photo_id'] = InsightImages::save_author_photo($request->file('photo'), $data['name'])->image_id;
            } elseif ($request->boolean('remove_photo')) {
                $data['photo_id'] = null;
            }
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'The server couldn\'t process this photo. Save it as a JPG and try again.');
        }
        $author->fill($data)->save();
        if ($old_photo && $old_photo->image_id !== $author->photo_id) {
            InsightImages::delete($old_photo);
        }

        return redirect()->route('insight_authors')->with('success', $author->name . '\'s profile ' . $done . '.');
    }

    private function form_data(InsightAuthor $author): array
    {
        $admins = User::where('is_admin', 1)->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'email']);
        $upload_limit = InsightImages::upload_limit_kb();

        return compact('author', 'admins', 'upload_limit');
    }

    private function decrypt_id($id)
    {
        try {
            return decrypt($id);
        } catch (DecryptException $e) {
            abort(404);
        }
    }
}
