<?php

use Caesarali\LivewireFileUpload\FileUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('registers the file upload component', function () {
    expect(Livewire::new('file-upload'))->toBeInstanceOf(FileUpload::class);
});

it('uses the FilePond default placeholder when no slot is given', function () {
    expect(Livewire::mount('file-upload'))
        ->not->toContain('pond.setOptions({ labelIdle:');
});

it('keeps a valid FilePond name and removes its redundant form field on submit', function () {
    expect(Livewire::mount('file-upload'))
        ->toContain('name\\u0022:\\u0022filepond-')
        ->toContain('x-on:formdata.capture.window=')
        ->toContain('formData.delete');
});

it('uses the default slot as a custom placeholder', function () {
    $html = Livewire::mount('file-upload', slots: [
        'default' => '<span>Choose your document</span>',
    ]);

    expect($html)
        ->toContain('pond.setOptions({ labelIdle:')
        ->toContain('Choose your document');
});

it('omits the browser file picker hint when mimetypes is omitted', function () {
    $html = Blade::render('<livewire:file-upload />');

    expect($html)->not->toContain('acceptedFileTypes', 'allowFileTypeValidation');
});

it('uses mimetypes as a file picker hint without FilePond rejecting files by MIME type', function () {
    $html = Blade::render('<livewire:file-upload mimetypes="image/jpeg,image/png" />');
    $options = Js::from([
        'acceptedFileTypes' => ['image/jpeg', 'image/png'],
        'allowFileTypeValidation' => false,
    ])->toHtml();

    expect($html)->toContain(Str::between($options, '{', '}'));
});

it('continues enforcing the server MIME rules from mimetypes', function () {
    Storage::fake('local');

    Livewire::test(FileUpload::class, ['mimetypes' => 'application/pdf'])
        ->set('file', UploadedFile::fake()->create('document.txt', 10, 'text/plain'))
        ->call('validateUploadedFile')
        ->assertHasErrors(['file' => 'mimetypes']);
});

it('uses a readable attribute name for multiple upload validation messages', function () {
    Storage::fake('local');

    $upload = Livewire::test(FileUpload::class, ['multiple' => true, 'mimetypes' => 'application/pdf'])
        ->set('file', [UploadedFile::fake()->create('document.txt', 10, 'text/plain')])
        ->call('validateUploadedFile')
        ->assertHasErrors(['file.0' => 'mimetypes']);

    expect($upload->errors()->first('file.0'))->toBe('The uploaded file field must be a file of type: application/pdf.');
});

it('renders a signed reference for a single temporary upload', function () {
    Storage::fake('local');

    Livewire::test(FileUpload::class, ['name' => 'document'])
        ->set('file', UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'))
        ->assertSee('_livewire_uploads[document]', escape: false);
});

it('renders signed references for multiple temporary uploads', function () {
    Storage::fake('local');

    Livewire::test(FileUpload::class, ['name' => 'documents', 'multiple' => true])
        ->set('file', [
            UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'),
        ])
        ->assertSee('_livewire_uploads[documents][]', escape: false);
});

it('initializes multiple uploads as an array', function () {
    Livewire::test(FileUpload::class, ['multiple' => true])
        ->assertSet('file', []);
});
