import assert from "node:assert/strict";
import { describe, it } from "node:test";
import { isTrustedOrigin } from "../originGuard.ts";

const allowed = ["http://localhost:3000"];

describe("isTrustedOrigin", () => {
  it("accepts the canonical origin", () => {
    assert.equal(isTrustedOrigin("http://localhost:3000", allowed), true);
  });

  it("accepts a trailing slash on the canonical origin", () => {
    assert.equal(isTrustedOrigin("http://localhost:3000/", allowed), true);
  });

  it("rejects a cross-site origin", () => {
    assert.equal(isTrustedOrigin("https://evil.example", allowed), false);
  });

  it("rejects a missing origin", () => {
    assert.equal(isTrustedOrigin(undefined, allowed), false);
    assert.equal(isTrustedOrigin("", allowed), false);
  });

  it("rejects a lookalike origin", () => {
    assert.equal(isTrustedOrigin("http://localhost:3000.evil.example", allowed), false);
    assert.equal(isTrustedOrigin("https://localhost:3000", allowed), false);
  });
});
