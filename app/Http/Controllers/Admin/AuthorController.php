<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuthorController extends Controller
{
    public function index()
    {
        return view('admin.authors.index', ['authors' => Author::withCount('blogs')->orderBy('name')->paginate(20)]);
    }

    public function create()
    {
        return view('admin.authors.form', ['author' => new Author()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $baseName = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9\-_]/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $destination = public_path('uploads/authors');
            $optimized = \App\Helpers\ImageOptimizer::optimize($file, $destination, $baseName);
            $data['image'] = 'uploads/authors/' . $optimized['main'];
        } else {
            unset($data['image']);
        }
        Author::create($data);

        return redirect()->route('admin.authors.index')->with('status', 'Author saved.');
    }

    public function edit(Author $author)
    {
        return view('admin.authors.form', compact('author'));
    }

    public function update(Request $request, Author $author)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['name'], $author->id);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $baseName = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9\-_]/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $destination = public_path('uploads/authors');
            $optimized = \App\Helpers\ImageOptimizer::optimize($file, $destination, $baseName);
            $data['image'] = 'uploads/authors/' . $optimized['main'];
        } else {
            unset($data['image']);
        }
        $author->update($data);

        return redirect()->route('admin.authors.index')->with('status', 'Author updated.');
    }

    public function destroy(Author $author)
    {
        $author->delete();

        return back()->with('status', 'Author deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140'],
            'email' => ['nullable', 'email', 'max:255'],
            'image' => ['nullable', 'image', 'max:1024'],
            'bio' => ['nullable', 'string'],
        ]);
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'author';
        $slug = $base;
        $count = 2;

        while (Author::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$count}";
            $count++;
        }

        return $slug;
    }
}
