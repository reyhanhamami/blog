<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\HomeSections;
use App\Support\PublicTemplate;
use Illuminate\Http\Request;

/** Superadmin only: see RequireSuperadmin on the route group. */
class TemplateController extends Controller
{
    public function preview(Request $request)
    {
        $preview = PublicTemplate::sessionPreview($request);
        if (! $preview) {
            return redirect()->route('admin.settings.edit')->with('error', 'Preview belum dimulai atau sudah berakhir. Klik Preview pada kartu template.');
        }

        return view('admin.templates.preview', ['template' => PublicTemplate::get($preview['template'])]);
    }

    public function stopPreview()
    {
        PublicTemplate::stopPreview();

        return redirect()->to(route('admin.settings.edit').'#public-template')->with('success', 'Preview template diakhiri.');
    }

    public function sections(string $template)
    {
        abort_unless(PublicTemplate::exists($template), 404);

        return view('admin.templates.sections', [
            'templateKey' => $template,
            'template' => PublicTemplate::get($template),
            'layout' => HomeSections::layout($template),
            'content' => HomeSections::content(),
        ]);
    }

    public function updateSections(Request $request, string $template)
    {
        abort_unless(PublicTemplate::exists($template), 404);
        $data = $request->validate(HomeSections::rules($template), HomeSections::messages());
        HomeSections::save($template, $data);

        return back()->with('success', 'Section homepage '.PublicTemplate::get($template)['name'].' disimpan.');
    }
}
