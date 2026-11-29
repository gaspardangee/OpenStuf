/* Uploads go to /api/upload.php on the same host, which stores the file and
   returns a public URL the generate request can carry. */
export async function uploadMedia(file: File): Promise<{ url: string }> {
  const form = new FormData();
  form.append("file", file, file.name);
  const res = await fetch("/api/upload.php", {
    method: "POST",
    body: form,
    credentials: "same-origin",
  });
  let payload: { url?: unknown; error?: unknown } = {};
  try {
    payload = (await res.json()) as typeof payload;
  } catch {
    /* fall through to the generic message */
  }
  if (!res.ok || typeof payload.url !== "string") {
    throw new Error(typeof payload.error === "string" ? payload.error : "Upload failed");
  }
  return { url: payload.url };
}
