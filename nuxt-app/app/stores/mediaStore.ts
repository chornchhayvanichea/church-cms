import {
  destroyMediaApi,
  indexMediaApi,
  storeMediaApi,
} from "~/services/media";
import type { PaginationMeta } from "~/types/dataWrapper";
import type { Media, UploadData } from "~/types/mediaTypes";

const emptyMeta = (): PaginationMeta => ({
  current_page: 1,
  last_page: 1,
  per_page: 30,
  total: 0,
  from: 0,
  to: 0,
});

export const useMediaStore = defineStore("media", () => {
  const media = ref<Media[]>([]);
  const loading = ref(false);
  const error = ref<string | null>(null);

  const ImageMedia = ref<Media[]>([]);
  const AudioMedia = ref<Media[]>([]);
  const VideoMedia = ref<Media[]>([]);

  // one meta per tab: a shared meta made the image pagination drive the video tab
  const imageMeta = ref<PaginationMeta>(emptyMeta());
  const audioMeta = ref<PaginationMeta>(emptyMeta());
  const videoMeta = ref<PaginationMeta>(emptyMeta());
  const allMeta = ref<PaginationMeta>(emptyMeta());

  const metaFor = (type?: string) => {
    if (type === "image") return imageMeta;
    if (type === "audio") return audioMeta;
    if (type === "video") return videoMeta;
    return allMeta;
  };

  const listFor = (type?: string) => {
    if (type === "image") return ImageMedia;
    if (type === "audio") return AudioMedia;
    if (type === "video") return VideoMedia;
    return media;
  };

  const images = ImageMedia;
  const audios = AudioMedia;
  const videos = VideoMedia;

  const getMedia = async (page = 1, type?: string) => {
    loading.value = true;
    error.value = null;
    try {
      const response = await indexMediaApi(page, type);
      listFor(type).value = response.data.data;
      metaFor(type).value = response.data.meta;
    } catch (e) {
      // surface it: swallowing this left the grid blank with no explanation
      error.value = getApiErrorMessage(e);
    } finally {
      loading.value = false;
    }
  };

  const removeMedia = async (id: number, force = false) => {
    try {
      await destroyMediaApi(id, force);
      // the grids render ImageMedia/AudioMedia/VideoMedia, not `media`
      const lists: [Ref<Media[]>, Ref<PaginationMeta>][] = [
        [media, allMeta],
        [ImageMedia, imageMeta],
        [AudioMedia, audioMeta],
        [VideoMedia, videoMeta],
      ];
      for (const [list, meta] of lists) {
        const before = list.value.length;
        list.value = list.value.filter((m) => m.id !== id);
        // UPagination derives its page count from total, so keep that honest
        if (list.value.length < before) {
          meta.value.total = Math.max(0, meta.value.total - 1);
        }
      }
    } catch (e: unknown) {
      const apiError = e as { response?: { data?: { in_use?: boolean } } };
      if (apiError?.response?.data?.in_use) {
        const confirmed = confirm("This media is in use. Delete anyway?");
        if (confirmed) await removeMedia(id, true);
        return;
      }
      error.value = getApiErrorMessage(e);
    }
  };

  const uploadMedia = async (data: UploadData) => {
    loading.value = true;
    error.value = null;
    try {
      await storeMediaApi(data);
      // reload just the bucket that changed, back at page 1
      await getMedia(1, data.collection);
    } catch (e) {
      error.value = getApiErrorMessage(e);
      throw e;
    } finally {
      loading.value = false;
    }
  };

  /** Clears cached pages so the next user never sees the previous one's media. */
  const reset = () => {
    media.value = [];
    ImageMedia.value = [];
    AudioMedia.value = [];
    VideoMedia.value = [];
    [imageMeta, audioMeta, videoMeta, allMeta].forEach(
      (m) => (m.value = emptyMeta()),
    );
    error.value = null;
  };

  return {
    media,
    meta: allMeta,
    imageMeta,
    audioMeta,
    videoMeta,
    loading,
    error,
    getMedia,
    uploadMedia,
    removeMedia,
    reset,
    images,
    audios,
    videos,
    ImageMedia,
    AudioMedia,
    VideoMedia,
  };
});
