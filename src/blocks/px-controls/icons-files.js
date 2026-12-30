/*
 * Icon font -> icon list mapping for the icon picker (no JSX, so it can be tested in Node).
 */

//===> Font Awesome version key ("fa6" | "fa7") from the icon font option; Font Awesome 5 (removed in 1.8.5) and UI Icons (removed in 2.0.2) use fa6, as phenix_assets() does <===//
export const faVersion = (iconFont) => {
    let version = String(iconFont || "").replace("fontawesome-", "fa").replace("-free", "").replace("-pro", "");
    if (version === "fa5" || version.startsWith("ui-icons")) return "fa6";
    return /^fa[67]$/.test(version) ? version : "fa7";
};

//===> Which family an icon font option belongs to <===//
export const iconFamily = (iconFont) => {
    if (!iconFont || iconFont === "none") return "none";
    return "fontawesome";
};

//===> JSON file for an icon font + weight (fab / far / fas) <===//
export const iconsFile = (iconFont, type) => {
    if (iconFamily(iconFont) !== "fontawesome") return null;

    const version = faVersion(iconFont);
    if (type === "fab") return `${version}-brands.json`;
    if (type === "far") return `${version}-regular.json`;
    return `${version}-solid.json`;
};

//===> Default weight/style when the current value has none <===//
export const defaultIconType = () => "fas";
