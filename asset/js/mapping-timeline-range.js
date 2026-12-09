/** Year range and dates for one map block. */
class MappingTimelineRange {
    constructor(element, onChange) {
        this.element = element;
        this.onChange = onChange;
        this.intervals = new Map();
        this.controls = element.querySelector('[data-date-controls]');
        this.track = element.querySelector('.mapping-timeline-range-slider');
        this.rail = this.track.querySelector('.mapping-timeline-range-rail');
        this.windowButton = this.rail.querySelector('[data-date-window]');
        this.startSlider = element.querySelector('[data-date-start-slider]');
        this.endSlider = element.querySelector('[data-date-end-slider]');
        this.selection = element.querySelector('[data-date-selection]');
        this.startLabel = this.selection.querySelector('[data-date-start-year]');
        this.endLabel = this.selection.querySelector('[data-date-end-year]');
        this.emptyMessage = element.querySelector('[data-date-empty]');
        this.unavailableMessage = element.querySelector('[data-date-unavailable]');
        this.listeners = new AbortController();
        const options = {signal: this.listeners.signal};
        this.startSlider.addEventListener('input', () => {
            this.setRange(Math.min(this.startSlider.valueAsNumber, this.end), this.end);
        }, options);
        this.endSlider.addEventListener('input', () => {
            this.setRange(this.start, Math.max(this.endSlider.valueAsNumber, this.start));
        }, options);
        this.controls.addEventListener('pointerdown', event => this.startWindowDrag(event), options);
        this.controls.addEventListener('pointermove', event => this.dragWindow(event), options);
        this.controls.addEventListener('lostpointercapture', event => {
            if (event.pointerId === this.windowDrag?.pointerId) this.endWindowDrag();
        }, options);
        this.windowButton.addEventListener('keydown', event => this.moveWindowWithKeys(event), options);
        element.setAttribute('aria-busy', 'true');
    }

    initialize(resourceIds) {
        let min = Infinity;
        let max = -Infinity;
        for (const {resource_id, start_year, end_year} of JSON.parse(this.element.dataset.events)) {
            const id = String(resource_id);
            if (!resourceIds.has(id) || !Number.isInteger(start_year) || !Number.isInteger(end_year) || start_year > end_year) {
                continue;
            }
            if (!this.intervals.has(id)) this.intervals.set(id, []);
            this.intervals.get(id).push({start_year, end_year});
            min = Math.min(min, start_year);
            max = Math.max(max, end_year);
        }
        this.element.removeAttribute('aria-busy');
        this.unavailableMessage.hidden = this.intervals.size > 0;
        if (!this.intervals.size) return;

        this.min = this.start = min;
        this.max = this.end = max;
        for (const slider of [this.startSlider, this.endSlider]) {
            slider.min = min;
            slider.max = max;
            slider.disabled = min === max;
        }
        this.controls.hidden = false;
        this.render();
        this.labelResizeObserver = new ResizeObserver(() => this.updateLabelSpacing());
        this.labelResizeObserver.observe(this.track);
    }

    get active() {
        return this.start > this.min || this.end < this.max;
    }

    setRange(start, end) {
        const changed = start !== this.start || end !== this.end;
        this.start = start;
        this.end = end;
        this.render();
        if (changed) this.onChange();
    }

    startWindowDrag(event) {
        if (!event.isPrimary || event.button !== 0 || this.windowDrag || this.windowButton.disabled
            || !event.target.closest('[data-date-window], [data-date-start-year], [data-date-end-year]')) return;

        const width = this.rail.getBoundingClientRect().width;
        if (!width) return;
        event.preventDefault();
        this.controls.setPointerCapture(event.pointerId);
        this.windowDrag = {
            pointerId: event.pointerId,
            x: event.clientX,
            start: this.start,
            duration: this.end - this.start,
            yearsPerPixel: (this.max - this.min) / width,
        };
        this.controls.classList.add('is-dragging-window');
    }

    dragWindow(event) {
        const drag = this.windowDrag;
        if (event.pointerId !== drag?.pointerId) return;

        const years = Math.round((event.clientX - drag.x) * drag.yearsPerPixel);
        this.moveWindow(drag.start + years, drag.duration);
    }

    endWindowDrag() {
        this.windowDrag = null;
        this.controls.classList.remove('is-dragging-window');
    }

    moveWindowWithKeys(event) {
        const duration = this.end - this.start;
        let start;
        switch (event.key) {
            case 'ArrowLeft': start = this.start - 1; break;
            case 'ArrowRight': start = this.start + 1; break;
            case 'Home': start = this.min; break;
            case 'End': start = this.max - duration; break;
            default: return;
        }
        event.preventDefault();
        this.moveWindow(start, duration);
    }

    moveWindow(start, duration) {
        const clampedStart = Math.min(Math.max(start, this.min), this.max - duration);
        if (clampedStart !== this.start) this.setRange(clampedStart, clampedStart + duration);
    }

    render() {
        this.startSlider.value = this.start;
        this.endSlider.value = this.end;
        this.startLabel.textContent = this.start;
        this.endLabel.textContent = this.end;
        this.endLabel.hidden = this.start === this.end;
        this.windowButton.disabled = !this.active;
        this.controls.classList.toggle('can-move-window', this.active);
        this.track.classList.toggle('is-at-end', this.start === this.max);
        this.track.classList.toggle('is-collapsed', this.start === this.end && this.min < this.max);

        const extent = this.max - this.min;
        const startPercent = extent ? (this.start - this.min) / extent * 100 : 0;
        const endPercent = extent ? (this.end - this.min) / extent * 100 : 100;
        this.controls.style.setProperty('--mapping-range-start', `${startPercent}%`);
        this.controls.style.setProperty('--mapping-range-end', `${endPercent}%`);
        this.updateLabelSpacing();
    }

    updateLabelSpacing() {
        const labelsTouch = !this.endLabel.hidden
            && this.endLabel.getBoundingClientRect().left - this.startLabel.getBoundingClientRect().right < 4;
        this.selection.classList.toggle('is-staggered', labelsTouch);
    }

    matches(layer) {
        if (!this.active) return true;
        const intervals = this.intervals.get(String(layer.mapping_resource_id));
        return !!intervals?.some(interval => this.matchesTimelineEvent(interval));
    }

    matchesTimelineEvent({start_year, end_year}) {
        return !this.active || (start_year <= this.end && end_year >= this.start);
    }

    updateEmpty(hasFeatures) {
        this.emptyMessage.hidden = !this.active || hasFeatures;
    }

    destroy() {
        this.listeners.abort();
        const pointerId = this.windowDrag?.pointerId;
        if (pointerId !== undefined && this.controls.hasPointerCapture(pointerId)) {
            this.controls.releasePointerCapture(pointerId);
        }
        this.endWindowDrag();
        this.labelResizeObserver?.disconnect();
        this.controls.hidden = true;
        this.emptyMessage.hidden = true;
        this.unavailableMessage.hidden = true;
    }
}

/** Fit one TimelineJS navigation view to the map's selected years. */
class MappingTimelineRangeViewport {
    constructor(nav, range) {
        this.nav = nav;
        this.range = range;
        this.getTimeScale = nav._getTimeScale;
        this.updateDisplay = nav.updateDisplay;
        this.positionTicks = nav.timeaxis.positionTicks;

        const bounds = document.createElement('div');
        bounds.className = 'mapping-timeline-window-bounds';
        bounds.setAttribute('aria-hidden', 'true');
        this.startLabel = document.createElement('span');
        this.endLabel = document.createElement('span');
        bounds.append(this.startLabel, this.endLabel);
        nav._el.timeaxis.append(bounds);
        this.bounds = bounds;

        nav._getTimeScale = () => this.createWindowScale();
        nav.timeaxis.positionTicks = (scale, ...args) => {
            this.positionTicks.call(nav.timeaxis, scale, ...args);
            this.positionBoundaries(scale);
        };
        nav.updateDisplay = (...args) => {
            this.updateDisplay.apply(nav, args);
            // TimelineJS also redraws when the rail enters the screen.
            if (nav.options.scale_factor === this.fitFactor) this.positionWindow();
        };
        this.resizeObserver = new ResizeObserver(() => {
            if (nav._el.container.offsetWidth !== this.width) this.scheduleFit();
        });
        this.resizeObserver.observe(nav._el.container);
    }

    createWindowScale() {
        const nav = this.nav;
        if (!this.startDate) return this.getTimeScale.call(nav);

        const config = nav.config;
        const clipDate = date => {
            if (date.getTime() < this.startDate.getTime()) return this.startDate;
            if (date.getTime() > this.endDate.getTime()) return this.endDate;
            return date;
        };
        // Use projected dates for layout so overlapping intervals stay on screen without
        // changing their actual dates or the timeline's event and map-selection state.
        const layoutConfig = Object.create(config);
        layoutConfig.getEarliestDate = () => this.startDate;
        layoutConfig.getLatestDate = () => this.endDate;
        layoutConfig.events = config.events.map(event => ({
            ...event,
            start_date: clipDate(event.start_date),
            end_date: event.end_date && clipDate(event.end_date),
        }));
        nav.config = layoutConfig;
        try {
            return this.getTimeScale.call(nav);
        } finally {
            nav.config = config;
        }
    }

    positionBoundaries(scale) {
        if (!this.startDate) return;

        const start = this.startDate.getTime();
        const end = this.endDate.getTime();
        const startX = scale.getPosition(start);
        const endX = scale.getPosition(this.endYearDate.getTime());
        this.startLabel.style.left = `${startX}px`;
        this.endLabel.style.left = `${endX}px`;
        const startClearance = this.startLabel.offsetWidth / 2 + 12;
        const endClearance = this.endLabel.offsetWidth / 2 + 12;
        const {major_ticks, minor_ticks} = this.nav.timeaxis;
        for (const {date, tick_text} of major_ticks.concat(minor_ticks)) {
            const time = date.getTime();
            const x = scale.getPosition(time);
            const nearBoundary = Math.abs(x - startX) < startClearance
                || (!this.endLabel.hidden && Math.abs(x - endX) < endClearance);
            tick_text.style.visibility = time < start || time >= end || nearBoundary ? 'hidden' : '';
        }
    }

    scheduleFit() {
        if (this.frame) return;
        this.frame = requestAnimationFrame(() => {
            this.frame = null;
            this.fit();
        });
    }

    fit() {
        const nav = this.nav;
        const width = nav._el.container.offsetWidth;
        const {start, end} = this.range;
        if (!width || !Number.isInteger(start) || !nav.config.events.length) return;

        // Use TimelineJS's own date type for the current human or cosmological scale.
        const DateType = nav.config.events[0].start_date.constructor;
        this.startDate = new DateType({year: start});
        this.endYearDate = new DateType({year: end});
        this.endDate = new DateType({year: end + 1});
        this.startLabel.textContent = start;
        this.endLabel.textContent = end;
        this.endLabel.hidden = start === end;

        this.width = width;
        // Leave space for the navigation buttons and a card anchored at the right edge.
        this.leftPadding = Math.min(52, width / 4);
        const rightPadding = Math.min(nav.options.marker_width_min + 12, width / 2);
        this.fitFactor = (width - this.leftPadding - rightPadding) / width;
        nav.options.scale_factor = this.fitFactor;
        const levels = nav.options.zoom_sequence;
        nav.fire('zoomtoggle', {zoom: 'out', show: this.fitFactor > levels[0]});
        nav.fire('zoomtoggle', {zoom: 'in', show: this.fitFactor < levels[levels.length - 1]});
        nav._drawTimeline(true);
        nav.updateDisplay(width);
    }

    positionWindow() {
        const nav = this.nav;
        nav.animator?.stop();
        nav.animate_css = false;
        nav._el.slider.classList.remove('tl-timenav-slider-animate');
        nav._el.slider.style.left = `${this.leftPadding}px`;
        nav._dispatchVisibleTicksChange();
    }

    destroy() {
        cancelAnimationFrame(this.frame);
        this.resizeObserver.disconnect();
        this.nav._getTimeScale = this.getTimeScale;
        this.nav.timeaxis.positionTicks = this.positionTicks;
        this.nav.updateDisplay = this.updateDisplay;
        this.bounds.remove();
    }
}
