export function recenterNode(container, node, { xRatio = 0.5, yRatio = 0.2 } = {}) {
    if (!node) return;

    const svg = container.querySelector("svg");
    if (!svg || !svg.__panZoomInstance) return;
    const panZoom = svg.__panZoomInstance;
    const bbox = node.getBBox();
    const containerRect = container.getBoundingClientRect();
    const svgWidth = svg.viewBox.baseVal.width;
    const svgHeight = svg.viewBox.baseVal.height;
    const viewWidth = containerRect.width / panZoom.getZoom();
    const viewHeight = containerRect.height / panZoom.getZoom();

    let newX = bbox.x + bbox.width * 0.5 - viewWidth * xRatio;
    let newY = bbox.y + bbox.height * 0.5 - viewHeight * yRatio;

    if (bbox.width <= viewWidth) {
        if (newX + viewWidth > bbox.x + bbox.width) newX = bbox.x + bbox.width - viewWidth;
        if (newX < bbox.x) newX = bbox.x;
    }
    if (bbox.height <= viewHeight) {
        if (newY + viewHeight > bbox.y + bbox.height) newY = bbox.y + bbox.height - viewHeight;
        if (newY < bbox.y) newY = bbox.y;
    }

    if (bbox.width > viewWidth) newX = bbox.x;
    if (bbox.height > viewHeight) newY = bbox.y;

    newX = Math.min(Math.max(newX, 0), Math.max(svgWidth - viewWidth, 0));
    newY = Math.min(Math.max(newY, 0), Math.max(svgHeight - viewHeight, 0));

    panZoom.pan({ x: -newX, y: -newY });
}
