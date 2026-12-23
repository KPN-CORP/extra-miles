@extends('layouts_.vertical', ['page_title' => __('Banner')])

@section('css')
    @include('layouts_.shared.admin-datatable-css')
    @include('pages.admin.wellness.partials.page-css')
    <style>
        .banner-thumb {
            width: 128px;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            border-radius: .375rem;
            background: var(--ct-light);
        }

        .banner-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: .5rem;
        }

        .banner-preview-grid img {
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            border-radius: .375rem;
        }

        tr.banner-hidden .banner-thumb {
            opacity: .45;
        }

        /* --- Arrange order dialog -------------------------------------------- */
        .banner-sort-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .banner-sort-item {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .5rem .75rem;
            margin-bottom: .5rem;
            border: 1px solid var(--ct-border-color);
            border-radius: .5rem;
            background: var(--ct-secondary-bg, #fff);
            cursor: grab;
        }

        .banner-sort-item.is-dragging {
            opacity: .4;
        }

        .banner-sort-item.is-hidden .banner-sort-thumb {
            opacity: .45;
        }

        .banner-sort-position {
            width: 1.75rem;
            height: 1.75rem;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--ct-primary);
            color: #fff;
            font-weight: 600;
            font-size: .8rem;
        }

        .banner-sort-thumb {
            width: 96px;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            border-radius: .25rem;
            flex-shrink: 0;
        }

        .banner-sort-title {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="page-title mb-0">{{ __('Banner') }}</h4>
        <div class="d-flex gap-2">
            @if($banners->count() > 1)
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#arrangeBannerModal">
                    <i class="ri-drag-move-2-line me-1"></i> {{ __('Arrange Order') }}
                </button>
            @endif
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadBannerModal">
                <i class="ri-upload-2-line me-1"></i> {{ __('Upload Banners') }}
            </button>
        </div>
    </div>

    @include('pages.admin.wellness.partials.errors')

    <div class="alert alert-light border small">
        <i class="ri-information-line me-1"></i>
        {{ __('Shown banners rotate at the top of the employee app home screen, in the order below. Use 16:9 images (1920x1080 recommended) and keep the bottom-left corner clear: the greeting band overlaps it.') }}
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm nowrap w-100 align-middle js-datatable">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Order') }}</th>
                                    <th class="no-sort">{{ __('Image') }}</th>
                                    <th>{{ __('Title') }}</th>
                                    <th>{{ __('Link') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th class="no-sort">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($banners as $banner)
                                    <tr class="{{ $banner->is_visible ? '' : 'banner-hidden' }}">
                                        <td>{{ $banner->sort_order }}</td>
                                        <td>
                                            <a href="{{ route('images.show', $banner->image) }}" target="_blank">
                                                <img src="{{ route('images.show', $banner->image) }}" alt="{{ $banner->title }}" class="banner-thumb" loading="lazy">
                                            </a>
                                        </td>
                                        <td>{{ \Illuminate\Support\Str::limit($banner->title, 60) }}</td>
                                        <td>
                                            @if($banner->link_url)
                                                <span class="text-muted small">{{ \Illuminate\Support\Str::limit($banner->link_url, 50) }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $banner->is_visible ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $banner->is_visible ? __('Shown') : __('Hidden') }}
                                            </span>
                                        </td>
                                        <td>
                                            <form action="{{ route('banners.toggle', $banner->encrypted_id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-secondary btn-sm"
                                                    title="{{ $banner->is_visible ? __('Hide') : __('Show') }}">
                                                    <i class="{{ $banner->is_visible ? 'ri-eye-off-line' : 'ri-eye-line' }}"></i>
                                                </button>
                                            </form>
                                            <button type="button"
                                                class="btn btn-outline-warning btn-sm js-edit-banner"
                                                data-url="{{ route('banners.update', $banner->encrypted_id) }}"
                                                data-title="{{ $banner->title }}"
                                                data-link="{{ $banner->link_url }}"
                                                data-order="{{ $banner->sort_order }}"
                                                data-visible="{{ $banner->is_visible ? 1 : 0 }}"
                                                data-image="{{ route('images.show', $banner->image) }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editBannerModal">
                                                <i class="ri-edit-box-line"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm js-confirm"
                                                data-form="delete-banner-{{ $banner->id }}"
                                                data-text="{{ __('This banner and its image will be deleted permanently.') }}">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                            <form id="delete-banner-{{ $banner->id }}" class="d-none"
                                                action="{{ route('banners.destroy', $banner->encrypted_id) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Upload --}}
    <div class="modal fade" id="uploadBannerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="{{ route('banners.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Upload Banners') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="upload-banner-images" class="form-label">{{ __('Images') }} <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="upload-banner-images" name="images[]"
                                accept="image/jpeg,image/png,image/webp" multiple required>
                            <div class="form-text">
                                {{ __('Pick up to :max images at once; each one becomes its own slide. JPG, PNG or WEBP, max 2 MB each.', ['max' => $maxUploads]) }}
                            </div>
                        </div>
                        <div class="banner-preview-grid mb-3" id="upload-banner-preview"></div>

                        <div class="mb-3">
                            <label for="upload-banner-link" class="form-label">{{ __('Link') }}</label>
                            <input type="text" class="form-control" id="upload-banner-link" name="link_url" maxlength="500"
                                placeholder="/wellness">
                            <div class="form-text">{{ __('Optional. An app page such as /wellness, or a full https:// address. Applied to every uploaded image.') }}</div>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="upload-banner-visible" name="is_visible" value="1" checked>
                            <label class="form-check-label" for="upload-banner-visible">{{ __('Show on the app right away') }}</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Upload') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Arrange order --}}
    <div class="modal fade" id="arrangeBannerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form action="{{ route('banners.reorder') }}" method="POST" id="arrangeBannerForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Arrange Order') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">
                            {{ __('Drag a banner to move it, or use the arrows. Number 1 is the first slide on the app. Hidden banners keep their place for when they are shown again.') }}
                        </p>
                        <ol class="banner-sort-list" id="banner-sort-list">
                            @foreach($banners as $banner)
                                <li class="banner-sort-item {{ $banner->is_visible ? '' : 'is-hidden' }}" draggable="true">
                                    <input type="hidden" name="ids[]" value="{{ $banner->encrypted_id }}">
                                    <i class="ri-draggable text-muted fs-5" aria-hidden="true"></i>
                                    <span class="banner-sort-position js-position">{{ $loop->iteration }}</span>
                                    <img src="{{ route('images.show', $banner->image) }}" alt="" class="banner-sort-thumb" loading="lazy" draggable="false">
                                    <span class="banner-sort-title">{{ $banner->title }}</span>
                                    <span class="badge {{ $banner->is_visible ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                        {{ $banner->is_visible ? __('Shown') : __('Hidden') }}
                                    </span>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary js-move" data-dir="up" title="{{ __('Move up') }}">
                                            <i class="ri-arrow-up-line"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary js-move" data-dir="down" title="{{ __('Move down') }}">
                                            <i class="ri-arrow-down-line"></i>
                                        </button>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Save Order') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit --}}
    <div class="modal fade" id="editBannerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="" id="editBannerForm" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Edit Banner') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <img src="" alt="" id="edit-banner-preview" class="w-100 rounded mb-3" style="aspect-ratio: 16 / 9; object-fit: cover;">

                        <div class="mb-3">
                            <label for="edit-banner-image" class="form-label">{{ __('Replace image') }}</label>
                            <input type="file" class="form-control" id="edit-banner-image" name="image" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="mb-3">
                            <label for="edit-banner-title" class="form-label">{{ __('Title') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit-banner-title" name="title" maxlength="150" required>
                            <div class="form-text">{{ __('Read aloud by screen readers; not printed on the slide.') }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="edit-banner-link" class="form-label">{{ __('Link') }}</label>
                            <input type="text" class="form-control" id="edit-banner-link" name="link_url" maxlength="500" placeholder="/wellness">
                        </div>
                        <div class="mb-3">
                            <label for="edit-banner-order" class="form-label">{{ __('Order') }} <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="edit-banner-order" name="sort_order" min="0" max="9999" required>
                            <div class="form-text">{{ __('Lower numbers come first.') }}</div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="edit-banner-visible" name="is_visible" value="1">
                            <label class="form-check-label" for="edit-banner-visible">{{ __('Shown') }}</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('layouts_.shared.admin-datatable-js')
    @include('pages.admin.wellness.partials.confirm-js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var maxUploads = @json($maxUploads);
            var uploadInput = document.getElementById('upload-banner-images');
            var uploadPreview = document.getElementById('upload-banner-preview');

            // Thumbnails of what is about to be uploaded, in upload (= slide) order.
            uploadInput.addEventListener('change', function () {
                uploadPreview.innerHTML = '';
                uploadInput.setCustomValidity(
                    uploadInput.files.length > maxUploads
                        ? @json(__('Pick at most :max images.', ['max' => $maxUploads]))
                        : ''
                );

                Array.prototype.forEach.call(uploadInput.files, function (file) {
                    var img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = function () { URL.revokeObjectURL(img.src); };
                    uploadPreview.appendChild(img);
                });
            });

            // Arrange order: native drag-and-drop plus up/down buttons. The hidden
            // ids[] inputs travel with their <li>, so the DOM order is what is
            // posted -- no separate state to keep in sync.
            var sortList = document.getElementById('banner-sort-list');

            if (sortList) {
                var dragged = null;

                var renumber = function () {
                    sortList.querySelectorAll('.js-position').forEach(function (badge, index) {
                        badge.textContent = index + 1;
                    });
                };

                sortList.addEventListener('dragstart', function (event) {
                    dragged = event.target.closest('.banner-sort-item');
                    if (!dragged) {
                        return;
                    }
                    dragged.classList.add('is-dragging');
                    event.dataTransfer.effectAllowed = 'move';
                    // Firefox does not start a drag without data.
                    event.dataTransfer.setData('text/plain', '');
                });

                sortList.addEventListener('dragover', function (event) {
                    if (!dragged) {
                        return;
                    }
                    event.preventDefault();

                    var target = event.target.closest('.banner-sort-item');
                    if (!target || target === dragged) {
                        return;
                    }

                    // Upper half of the hovered item: drop before it; lower half: after.
                    var box = target.getBoundingClientRect();
                    var after = event.clientY > box.top + box.height / 2;
                    sortList.insertBefore(dragged, after ? target.nextSibling : target);
                    renumber();
                });

                sortList.addEventListener('dragend', function () {
                    if (dragged) {
                        dragged.classList.remove('is-dragging');
                        dragged = null;
                    }
                    renumber();
                });

                sortList.addEventListener('click', function (event) {
                    var button = event.target.closest('.js-move');
                    if (!button) {
                        return;
                    }

                    var item = button.closest('.banner-sort-item');
                    if (button.dataset.dir === 'up' && item.previousElementSibling) {
                        sortList.insertBefore(item, item.previousElementSibling);
                    } else if (button.dataset.dir === 'down' && item.nextElementSibling) {
                        sortList.insertBefore(item.nextElementSibling, item);
                    }
                    renumber();
                    button.focus();
                });
            }

            var editImage = document.getElementById('edit-banner-image');
            var editPreview = document.getElementById('edit-banner-preview');

            editImage.addEventListener('change', function () {
                if (editImage.files[0]) {
                    editPreview.src = URL.createObjectURL(editImage.files[0]);
                }
            });

            // Delegated, not bound per button: DataTables keeps rows of other
            // pages outside the document when this runs.
            document.addEventListener('click', function (event) {
                var button = event.target.closest('.js-edit-banner');
                if (!button) {
                    return;
                }

                document.getElementById('editBannerForm').action = button.dataset.url;
                document.getElementById('edit-banner-title').value = button.dataset.title;
                document.getElementById('edit-banner-link').value = button.dataset.link || '';
                document.getElementById('edit-banner-order').value = button.dataset.order;
                document.getElementById('edit-banner-visible').checked = button.dataset.visible === '1';
                editImage.value = '';
                editPreview.src = button.dataset.image;
                editPreview.alt = button.dataset.title;
            });
        });
    </script>
@endpush
