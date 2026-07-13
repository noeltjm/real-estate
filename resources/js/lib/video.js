// Resolve a property video ({ kind, src }) into something renderable.
// Returns { type: 'video' | 'iframe' | 'link', src }.
// Pass { autoplay: true } for muted, looping hover previews.
export function resolveVideo(video, { autoplay = false } = {}) {
    const src = video?.src ?? '';

    if (video?.kind === 'file') {
        return { type: 'video', src };
    }

    const yt = src.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([\w-]{11})/);
    if (yt) {
        const params = autoplay
            ? `?autoplay=1&mute=1&controls=0&loop=1&playsinline=1&rel=0&playlist=${yt[1]}`
            : '?rel=0';
        return { type: 'iframe', src: `https://www.youtube.com/embed/${yt[1]}${params}` };
    }

    const vimeo = src.match(/vimeo\.com\/(?:video\/)?(\d+)/);
    if (vimeo) {
        const params = autoplay ? '?autoplay=1&muted=1&loop=1&background=1' : '';
        return { type: 'iframe', src: `https://player.vimeo.com/video/${vimeo[1]}${params}` };
    }

    if (src.includes('facebook.com/') || src.includes('fb.watch/')) {
        const extra = autoplay ? '&autoplay=true&mute=1' : '';
        return {
            type: 'iframe',
            src: `https://www.facebook.com/plugins/video.php?href=${encodeURIComponent(src)}&show_text=false&width=560${extra}`,
        };
    }

    if (/\.(mp4|webm|ogg|mov)(\?|$)/i.test(src)) {
        return { type: 'video', src };
    }

    return { type: 'link', src };
}
