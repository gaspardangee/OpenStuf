import type { NextConfig } from "next";

/* Exported as static files for Hostinger; the server-side pieces live in
   public/api/*.php (copied as-is into out/api/). */
const nextConfig: NextConfig = {
  output: "export",
  images: { unoptimized: true },
};

export default nextConfig;
