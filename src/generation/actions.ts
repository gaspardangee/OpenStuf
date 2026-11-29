/* Static-export build: the studio ships as plain files, and the few things that
   must stay off the browser (the platform key, the calls that carry it, and
   uploads) live in small PHP endpoints under /api/. The exported names and
   shapes match the original server actions, so the studio is unchanged. */

import { getModel, parseSettings } from "./catalog";
import type { GenerationPlane } from "./catalog/types";
import { MissingCredentialsError, parseCredentialInput } from "./credentials";
import type { QueuedGeneration, StatusResult } from "./platform";
import { toPlatform } from "./to-platform";

const API = "/api";

export async function savePlatformCredentials(data: unknown) {
  /* Validate here first so a malformed key gets a clear message without a
     round trip; the endpoint checks again. */
  const { apiKey } = parseCredentialInput(data);
  await call("key.php", { method: "POST", body: { api_key: apiKey } });
}

export async function clearPlatformCredentials() {
  await call("key.php", { method: "DELETE" });
}

export async function hasPlatformCredentials(): Promise<boolean> {
  const result = (await call("key.php", { method: "GET" })) as { present?: unknown };
  return result?.present === true;
}

export async function submitGeneration(plane: GenerationPlane): Promise<QueuedGeneration> {
  const model = getModel(plane.model);
  const parsed: GenerationPlane = {
    ...plane,
    settings: parseSettings(model, plane.settings),
  };
  const { path, body } = toPlatform(parsed);
  return (await call("generate.php", { method: "POST", body: { path, body } })) as QueuedGeneration;
}

export async function getGenerationStatuses(data: unknown): Promise<StatusResult[]> {
  const requestIds = parseRequestIds(data);
  return (await call("status.php", { method: "POST", body: { requestIds } })) as StatusResult[];
}

async function call(
  endpoint: string,
  { method, body }: { method: "GET" | "POST" | "DELETE"; body?: unknown },
): Promise<unknown> {
  const response = await fetch(`${API}/${endpoint}`, {
    method,
    credentials: "same-origin",
    cache: "no-store",
    headers: body === undefined ? undefined : { "Content-Type": "application/json" },
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  const text = await response.text();
  let payload: unknown = null;
  if (text) {
    try {
      payload = JSON.parse(text);
    } catch {
      payload = text;
    }
  }
  if (!response.ok) {
    const detail =
      payload && typeof payload === "object" && "error" in payload
        ? String((payload as { error: unknown }).error)
        : `Request failed (${response.status})`;
    if (response.status === 401 || detail === "Missing platform key") {
      throw new MissingCredentialsError();
    }
    throw new Error(detail);
  }
  return payload;
}

function parseRequestIds(data: unknown): string[] {
  if (data === null || typeof data !== "object" || Array.isArray(data)) {
    throw new Error("Invalid status payload");
  }
  const requestIds = (data as { requestIds?: unknown }).requestIds;
  if (!Array.isArray(requestIds) || requestIds.length === 0) throw new Error("Invalid request ids");
  return requestIds.map((requestId) => {
    if (typeof requestId !== "string" || !requestId) throw new Error("Invalid request id");
    return requestId;
  });
}
