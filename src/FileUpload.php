<?php

namespace Caesarali\LivewireFileUpload;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\LivewireFilepond\WithFilePond;

class FileUpload extends Component
{
    use WithFilePond;

    public mixed $file = null;

    public string $name = 'files';

    public bool $multiple = false;

    public bool $required = false;

    public bool $disabled = false;

    public ?int $maxFiles = null;

    public ?string $mimetypes = null;

    /** @var array<int, mixed> */
    public array $validationRules = [];

    public string $maxFilesMessage = 'You can upload a maximum of :max files.';

    public function mount(): void
    {
        if ($this->multiple) {
            $this->file = [];
        }
    }

    public function rules(): array
    {
        $fileRules = ['required', 'file', ...$this->validationRules];

        if ($this->mimetypes !== null) {
            $fileRules[] = "mimetypes:{$this->mimetypes}";
        }

        if (! $this->multiple) {
            return ['file' => $fileRules];
        }

        $filesRules = ['required', 'array'];

        if ($this->maxFiles !== null) {
            $filesRules[] = "max:{$this->maxFiles}";
        }

        return [
            'file' => $filesRules,
            'file.*' => $fileRules,
        ];
    }

    protected function validationAttributes(): array
    {
        return ['file.*' => __('uploaded file')];
    }

    public function validateUploadedFile(): bool
    {
        $this->validate();

        return true;
    }

    public function setMaxFilesError(string $message): void
    {
        $this->addError('file', $message);
    }

    /** @return array<int, string> */
    #[Computed]
    public function signedFilePaths(): array
    {
        return collect(Arr::wrap($this->file))
            ->filter(fn (mixed $file): bool => $file instanceof TemporaryUploadedFile)
            ->map(fn (TemporaryUploadedFile $file): string => TemporaryUploadedFile::signPath($file->getFilename()))
            ->values()
            ->all();
    }

    public function render(): View
    {
        $acceptedFileTypes = array_values(array_filter(array_map('trim', explode(',', $this->mimetypes ?? ''))));
        $filePondAttributes = $acceptedFileTypes === [] ? [] : [
            'accepted-file-types' => $acceptedFileTypes,
            'allow-file-type-validation' => false,
        ];

        return view('livewire-file-upload::file-upload', [
            'filePondAttributes' => new ComponentAttributeBag($filePondAttributes),
        ]);
    }
}
