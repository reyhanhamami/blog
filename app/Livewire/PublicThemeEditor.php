<?php

namespace App\Livewire;

use App\Support\PublicTemplate;
use App\Support\PublicTheme;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Colors require settings.manage. Choosing, previewing and activating a template changes the
 * whole site, so those actions are limited to Superadmin and checked on every call.
 */
class PublicThemeEditor extends Component
{
    public array $colors = [];

    /** Template whose colors are being edited; not necessarily the active one. */
    #[Locked]
    public string $template = PublicTemplate::DEFAULT;

    /** Changes whenever the server loads a new palette, so the client editor restarts from it. */
    #[Locked]
    public int $revision = 0;

    public function mount(): void
    {
        Gate::authorize('settings.manage');
        $this->load(PublicTemplate::active());
    }

    public function selectTemplate(string $template): void
    {
        $this->authorizeTemplates();
        abort_unless(PublicTemplate::exists($template), 422);
        $this->load($template);
    }

    /** Fill the form from another source. Nothing is stored until it is saved. */
    public function useColors(string $source): void
    {
        $this->authorizeTemplates();
        $this->load($this->template, match ($source) {
            'last' => PublicTheme::resolve($this->template),
            'default' => PublicTheme::defaults($this->template),
            'active' => PublicTheme::resolve(PublicTemplate::active()),
            default => abort(422),
        });
    }

    public function save(): void
    {
        Gate::authorize('settings.manage');
        if (! $this->colorsAreValid()) {
            return;
        }
        PublicTheme::save($this->colors, $this->template);
        $this->colors = PublicTheme::resolve($this->template);
        $this->dispatch('public-theme-saved');
    }

    public function activate(): void
    {
        $this->authorizeTemplates();
        abort_unless(PublicTemplate::exists($this->template), 422);
        if (! $this->colorsAreValid()) {
            return;
        }
        PublicTemplate::activate($this->template, $this->colors);
        $this->load($this->template);
        $this->dispatch('public-template-activated', name: PublicTemplate::get($this->template)['name']);
    }

    /** Return to the previously active template with the colors it had. */
    public function rollback(): void
    {
        $this->authorizeTemplates();
        $previous = PublicTemplate::previous();
        abort_unless($previous !== null, 422);
        PublicTemplate::activate($previous, PublicTheme::resolve($previous));
        $this->load($previous);
        $this->dispatch('public-template-activated', name: PublicTemplate::get($previous)['name']);
    }

    /** Start a session-only preview and return its address. */
    public function preview(string $template): ?string
    {
        $this->authorizeTemplates();
        abort_unless(PublicTemplate::exists($template), 422);
        // Unsaved colors are previewed for the template being edited.
        if ($template === $this->template && ! $this->colorsAreValid()) {
            return null;
        }
        PublicTemplate::startPreview($template, $template === $this->template ? $this->colors : PublicTheme::resolve($template));

        return route('admin.settings.templates.preview');
    }

    private function load(string $template, ?array $colors = null): void
    {
        $this->template = $template;
        $this->colors = $colors ?? PublicTheme::resolve($template);
        $this->revision++;
        $this->resetErrorBag();
    }

    private function authorizeTemplates(): void
    {
        abort_unless(auth()->user()?->role === 'superadmin', 403);
    }

    private function colorsAreValid(): bool
    {
        $this->validate(PublicTheme::rules(), ['regex' => 'Gunakan warna HEX enam digit, misalnya #E8AF4B.']);
        $valid = true;
        foreach (PublicTheme::contrastChecks($this->colors) as $check) {
            if ($check['critical']) {
                $this->addError('colors.'.$check['foreground'], $check['label'].': kontras di bawah 1.5:1. Perbaiki sebelum menyimpan.');
                $valid = false;
            }
        }

        return $valid;
    }

    public function render()
    {
        Gate::authorize('settings.manage');
        $templates = PublicTemplate::all();
        $presets = PublicTheme::presets();
        foreach ($templates as $key => $template) {
            $presets[$template['name']] = PublicTheme::defaults($key);
        }

        return view('livewire.public-theme-editor', [
            'defaults' => PublicTheme::defaults($this->template),
            'saved' => PublicTheme::resolve($this->template),
            'presets' => $presets,
            'groups' => PublicTheme::groups(),
            'shades' => PublicTheme::shades(),
            'managesTemplates' => auth()->user()->role === 'superadmin',
            'templates' => $templates,
            'activeTemplate' => PublicTemplate::active(),
            'previousTemplate' => PublicTemplate::previous(),
        ]);
    }
}
