<?php

namespace App\Http\Controllers;

use App\Models\InsightArticle;
use App\Models\InsightTopic;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * WWD Insights topics (the article categories): name, web address, description, icon and colour, SEO text, order,
 * on/off. Public at /insights/category/{slug}. A topic with articles can't be deleted (switch it off instead).
 */
class InsightTopicController extends Controller
{
    public function insight_topics()
    {
        try {
            $topics = InsightTopic::orderBy('sort_order')->orderBy('name')->get();
        } catch (\Throwable $e) {
            return view('insights.missing');
        }
        $counts = InsightArticle::selectRaw("topic_id, COUNT(*) as total, SUM(status IN ('scheduled','published') AND published_at <= ?) as live", [now()])
            ->groupBy('topic_id')->get()->keyBy('topic_id');

        return view('insights.topics', compact('topics', 'counts'));
    }

    public function insight_topic_create()
    {
        $topic = new InsightTopic(['icon' => 'book', 'color' => 'blue', 'is_active' => true, 'sort_order' => ((int) InsightTopic::max('sort_order')) + 1]);

        return view('insights.topic_form', compact('topic'));
    }

    public function insight_topic_store(Request $request)
    {
        $topic = InsightTopic::create($this->validated($request, new InsightTopic()));

        return redirect()->route('insight_topics')->with('success', 'Topic "' . $topic->name . '" added.');
    }

    public function edit_insight_topic($id)
    {
        $topic = InsightTopic::findOrFail($this->decrypt_id($id));

        return view('insights.topic_form', compact('topic'));
    }

    public function edit_insight_topic_action(Request $request, $id)
    {
        $topic = InsightTopic::findOrFail($this->decrypt_id($id));
        $topic->update($this->validated($request, $topic));

        return redirect()->route('insight_topics')->with('success', 'Topic "' . $topic->name . '" saved. The site shows the change now.');
    }

    public function delete_insight_topic($id)
    {
        $topic = InsightTopic::findOrFail($this->decrypt_id($id));
        if (InsightArticle::where('topic_id', $topic->topic_id)->exists()) {
            return redirect()->back()->with('error', '"' . $topic->name . '" has articles, so it can\'t be deleted. Switch it off instead, or move its articles first.');
        }
        $topic->delete();

        return redirect()->route('insight_topics')->with('success', 'Topic "' . $topic->name . '" deleted.');
    }

    private function validated(Request $request, InsightTopic $topic): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name')))]);
        $request->validate([
            'name'            => ['required', 'string', 'max:80'],
            'slug'            => ['required', 'string', 'max:90', Rule::unique('insight_topics', 'slug')->ignore($topic->topic_id, 'topic_id')],
            'description'     => 'nullable|string|max:300',
            'icon'            => ['required', Rule::in(array_keys(InsightTopic::ICONS))],
            'color'           => ['required', Rule::in(array_keys(InsightTopic::COLORS))],
            'seo_title'       => 'nullable|string|max:70',
            'seo_description' => 'nullable|string|max:170',
            'sort_order'      => 'nullable|integer|min:0|max:999',
            'is_active'       => 'nullable|in:1',
        ], [
            'name.required' => 'Give the topic a name.',
            'slug.unique'   => 'Another topic already uses this web address.',
        ]);
        $clean = fn ($field) => trim((string) $request->input($field)) ?: null;

        return [
            'name'            => trim($request->input('name')),
            'slug'            => $request->input('slug'),
            'description'     => $clean('description'),
            'icon'            => $request->input('icon'),
            'color'           => $request->input('color'),
            'seo_title'       => $clean('seo_title'),
            'seo_description' => $clean('seo_description'),
            'sort_order'      => (int) $request->input('sort_order', 0),
            'is_active'       => $request->boolean('is_active'),
            'updated_by'      => Auth::id(),
        ];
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
