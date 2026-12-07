<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PageContentController extends Controller
{
    private const DEFAULT_ABOUT_IMAGE = 'images/about/about-1760654278-9326.webp';

    public function about()
    {
        $sections = [];

        foreach ([
            ['key' => 'about_who_text', 'label' => __('site.about.who_we_are'), 'rows' => 6],
            ['key' => 'about_believe_text', 'label' => __('site.about.believe'), 'rows' => 3],
            ['key' => 'about_mission_text', 'label' => __('site.about.mission'), 'rows' => 3],
            ['key' => 'about_vision_text', 'label' => __('site.about.vision'), 'rows' => 3],
            ['key' => 'about_home_text', 'label' => __('site.about.home_ground'), 'rows' => 3],
        ] as $section) {
            $defaultKey = 'site.about.' . preg_replace('/^about_/', '', $section['key']);

            $section['en'] = SiteSetting::get($section['key'], __($defaultKey, [], 'en'));
            $section['bn'] = SiteSetting::get($section['key'] . '_bn', __($defaultKey, [], 'bn'));

            $sections[] = $section;
        }

        return view('backend.pages.about', [
            'sections' => $sections,
            'since' => SiteSetting::get('about_since', '2004'),
            'aboutImage' => SiteSetting::get('about_image', self::DEFAULT_ABOUT_IMAGE),
            'customSections' => json_decode(
                SiteSetting::get('about_custom_sections', '[]'),
                true,
                512,
                JSON_THROW_ON_ERROR
            ),
        ]);
    }

    public function updateAbout(Request $request)
    {
        $request->validate([
            'about_since' => ['nullable', 'string', 'max:20'],
            'about_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'remove_about_image' => ['nullable', 'boolean'],
            'about_who_text' => ['nullable', 'string'],
            'about_who_text_bn' => ['nullable', 'string'],
            'about_believe_text' => ['nullable', 'string'],
            'about_believe_text_bn' => ['nullable', 'string'],
            'about_mission_text' => ['nullable', 'string'],
            'about_mission_text_bn' => ['nullable', 'string'],
            'about_vision_text' => ['nullable', 'string'],
            'about_vision_text_bn' => ['nullable', 'string'],
            'about_home_text' => ['nullable', 'string'],
            'about_home_text_bn' => ['nullable', 'string'],
            'about_custom_sections' => ['nullable', 'array', 'max:20'],
            'about_custom_sections.*.title' => ['required', 'string', 'max:150'],
            'about_custom_sections.*.title_bn' => ['nullable', 'string', 'max:150'],
            'about_custom_sections.*.body' => ['required', 'string', 'max:5000'],
            'about_custom_sections.*.body_bn' => ['nullable', 'string', 'max:5000'],
        ]);

        SiteSetting::set('about_since', $request->input('about_since'));

        foreach ([
            'about_who_text',
            'about_believe_text',
            'about_mission_text',
            'about_vision_text',
            'about_home_text',
        ] as $key) {
            SiteSetting::set($key, $request->input($key));
            SiteSetting::set($key . '_bn', $request->input($key . '_bn'));
        }

        $customSections = collect($request->input('about_custom_sections', []))
            ->map(fn (array $section) => [
                'title' => trim($section['title']),
                'title_bn' => trim((string) ($section['title_bn'] ?? '')),
                'body' => trim($section['body']),
                'body_bn' => trim((string) ($section['body_bn'] ?? '')),
            ])
            ->values()
            ->all();

        SiteSetting::set(
            'about_custom_sections',
            json_encode($customSections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
        );

        $currentImage = SiteSetting::get('about_image');
        if ($request->hasFile('about_image')) {
            $newImage = $this->uploadAboutImage($request);
            SiteSetting::set('about_image', $newImage);
            $this->deleteAboutImage($currentImage);
        } elseif ($request->boolean('remove_about_image')) {
            SiteSetting::set('about_image', null);
            $this->deleteAboutImage($currentImage);
        }

        return redirect()->route('admin.pages.about.edit')->with('success', __('site.admin.saved'));
    }

    private function uploadAboutImage(Request $request): string
    {
        $file = $request->file('about_image');
        $directory = public_path('uploads/about');
        File::ensureDirectoryExists($directory);

        $filename = 'about-' . Str::random(16) . '.' . $file->extension();
        $file->move($directory, $filename);

        return 'uploads/about/' . $filename;
    }

    private function deleteAboutImage(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'uploads/about/')) {
            return;
        }

        $directory = realpath(public_path('uploads/about'));
        $file = realpath(public_path($path));

        if (! $directory || ! $file) {
            return;
        }

        $directoryPrefix = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (str_starts_with(strtolower($file), strtolower($directoryPrefix)) && is_file($file)) {
            File::delete($file);
        }
    }

    public function contact()
    {
        return view('backend.pages.contact', [
            'location' => SiteSetting::get('contact_location', 'East Shewrapara, Begum Rokeya Sarani, Mirpur, Dhaka - 1216, Bangladesh'),
            'locationBn' => SiteSetting::get('contact_location_bn', 'পূর্ব শেওড়াপাড়া, বেগম রোকেয়া সরণি, মিরপুর, ঢাকা - ১২১৬, বাংলাদেশ'),
            'phone' => SiteSetting::get('contact_phone', '01674297522'),
            'email' => SiteSetting::get('contact_email', 'info@rcb.com.bd'),
            'whatsapp' => SiteSetting::get('contact_whatsapp', 'https://wa.link/c1y139'),
        ]);
    }

    public function updateContact(Request $request)
    {
        $request->validate([
            'contact_location' => ['nullable', 'string'],
            'contact_location_bn' => ['nullable', 'string'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_whatsapp' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ([
            'contact_location',
            'contact_location_bn',
            'contact_phone',
            'contact_email',
            'contact_whatsapp',
        ] as $key) {
            SiteSetting::set($key, $request->input($key));
        }

        return redirect()->route('admin.pages.contact.edit')->with('success', __('site.admin.saved'));
    }
}
