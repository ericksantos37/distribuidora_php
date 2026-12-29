const siteName = document.title;

export function setPageTitle(title) {
    document.title = title ? `${title} | ${siteName}` : siteName;
}
