<?php

namespace App\Properties\Services;

use App\Models\User;
use App\Properties\Models\Property;
use App\Properties\Models\PropertyImage;
use App\Properties\Models\PropertyVideo;
use App\Properties\Repositories\PropertyRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PropertyService
{
    public function __construct(
        private readonly PropertyRepositoryInterface $properties,
    ) {}

    /** @param  array<string, mixed>  $filters */
    public function list(array $filters): LengthAwarePaginator
    {
        return $this->properties->paginate($filters);
    }

    public function listForAgent(User $agent): LengthAwarePaginator
    {
        return $this->properties->paginateForAgent($agent->id);
    }

    /**
     * Persist a new display order for a property's images.
     *
     * @param  list<int>  $orderedIds
     *
     * @throws AuthorizationException
     */
    public function reorderImages(User $actor, Property $property, array $orderedIds): void
    {
        $this->ensureOwnership($actor, $property);

        $position = 0;
        foreach ($orderedIds as $id) {
            $property->images()->whereKey($id)->update(['sort_order' => $position++]);
        }
    }

    /**
     * Toggle/set the featured flag. Admin-only (defence-in-depth; the route is
     * also admin-gated).
     *
     * @throws AuthorizationException
     */
    public function setFeatured(User $actor, Property $property, bool $featured): Property
    {
        if (! $actor->hasRole('admin')) {
            throw new AuthorizationException('Only admins can feature listings.');
        }

        return $this->properties->update($property, ['is_featured' => $featured]);
    }

    /** @throws AuthorizationException */
    public function deleteImage(User $actor, Property $property, PropertyImage $image): void
    {
        $this->ensureOwnership($actor, $property);

        abort_unless($image->property_id === $property->id, 404);

        Storage::disk($image->disk)->delete($image->path);
        $image->delete();
    }

    public function show(int $id): Property
    {
        $property = $this->properties->find($id);

        abort_if($property === null, 404);

        return $property;
    }

    /**
     * Create a listing owned by the acting agent.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $agent, array $data): Property
    {
        $this->guardFeatured($agent, $data);
        $images = $this->pullImages($data);
        $videos = $this->pullVideos($data);
        $links = $this->pullVideoLinks($data);
        $data['agent_id'] = $agent->id;

        $property = $this->properties->create($data);
        $this->storeImages($property, $images);
        $this->storeVideos($property, $videos, $links);

        return $property->load('images', 'videos');
    }

    /**
     * Update a listing. Only the owning agent (or an admin) may do so.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function update(User $actor, Property $property, array $data): Property
    {
        $this->ensureOwnership($actor, $property);

        $this->guardFeatured($actor, $data);
        $images = $this->pullImages($data);
        $videos = $this->pullVideos($data);
        $links = $this->pullVideoLinks($data);
        $property = $this->properties->update($property, $data);
        $this->storeImages($property, $images);
        $this->storeVideos($property, $videos, $links);

        return $property->load('images', 'videos');
    }

    /** @throws AuthorizationException */
    public function delete(User $actor, Property $property): void
    {
        $this->ensureOwnership($actor, $property);

        $this->properties->delete($property);
    }

    /**
     * Pull uploaded image files out of the attribute bag so they are not
     * mass-assigned to the model.
     *
     * @param  array<string, mixed>  $data
     * @return list<UploadedFile>
     */
    private function pullImages(array &$data): array
    {
        $images = $data['images'] ?? [];
        unset($data['images']);

        return array_values(array_filter(
            is_array($images) ? $images : [$images],
            fn ($file) => $file instanceof UploadedFile,
        ));
    }

    /**
     * Persist uploaded files to the public disk and record them, appending
     * after any existing images.
     *
     * @param  list<UploadedFile>  $images
     */
    private function storeImages(Property $property, array $images): void
    {
        if ($images === []) {
            return;
        }

        $order = (int) $property->images()->max('sort_order');

        foreach ($images as $file) {
            $path = $file->store("properties/{$property->id}", 'public');
            $property->images()->create([
                'path' => $path,
                'disk' => 'public',
                'sort_order' => ++$order,
            ]);
        }
    }

    /**
     * Pull uploaded video files out of the attribute bag.
     *
     * @param  array<string, mixed>  $data
     * @return list<UploadedFile>
     */
    private function pullVideos(array &$data): array
    {
        $videos = $data['videos'] ?? [];
        unset($data['videos']);

        return array_values(array_filter(
            is_array($videos) ? $videos : [$videos],
            fn ($file) => $file instanceof UploadedFile,
        ));
    }

    /**
     * Pull external video links out of the attribute bag.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function pullVideoLinks(array &$data): array
    {
        $links = $data['video_links'] ?? [];
        unset($data['video_links']);

        return array_values(array_filter(
            is_array($links) ? $links : [$links],
            fn ($v) => is_string($v) && trim($v) !== '',
        ));
    }

    /**
     * Persist uploaded video files and external links, appending after existing.
     *
     * @param  list<UploadedFile>  $videos
     * @param  list<string>  $links
     */
    private function storeVideos(Property $property, array $videos, array $links): void
    {
        if ($videos === [] && $links === []) {
            return;
        }

        $order = (int) $property->videos()->max('sort_order');

        foreach ($videos as $file) {
            $path = $file->store("properties/{$property->id}/videos", 'public');
            $property->videos()->create([
                'kind' => 'file',
                'path' => $path,
                'disk' => 'public',
                'sort_order' => ++$order,
            ]);
        }

        foreach ($links as $url) {
            $property->videos()->create([
                'kind' => 'link',
                'url' => $url,
                'sort_order' => ++$order,
            ]);
        }
    }

    /** @throws AuthorizationException */
    public function deleteVideo(User $actor, Property $property, PropertyVideo $video): void
    {
        $this->ensureOwnership($actor, $property);

        abort_unless($video->property_id === $property->id, 404);

        if ($video->kind === 'file' && $video->path) {
            Storage::disk($video->disk)->delete($video->path);
        }

        $video->delete();
    }

    /**
     * Only admins may set the "featured" flag. For anyone else, drop it from
     * the payload so a crafted request can't feature a listing — on update the
     * existing value is preserved; on create it falls back to the column default.
     *
     * @param  array<string, mixed>  $data
     */
    private function guardFeatured(User $actor, array &$data): void
    {
        if (! $actor->hasRole('admin')) {
            unset($data['is_featured']);
        }
    }

    /** @throws AuthorizationException */
    private function ensureOwnership(User $actor, Property $property): void
    {
        if ($actor->hasRole('admin') || $actor->id === $property->agent_id) {
            return;
        }

        throw new AuthorizationException('You may only manage your own listings.');
    }
}
