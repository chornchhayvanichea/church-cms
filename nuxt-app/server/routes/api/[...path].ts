import { proxyToLaravel } from "~~/server/utils/laravelProxy";

// Catch-all for the API: forwards /api/** to Laravel unchanged.
export default defineEventHandler(proxyToLaravel);
