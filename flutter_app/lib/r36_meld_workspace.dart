part of 'main.dart';

/// R69: gameplay surfaces must inherit the selected cosmetic theme just like
/// navigation, dialogs and store screens.  This adapter keeps the established
/// sky-luxury depth while sourcing accents, readable ink and surfaces from the
/// active Material [ColorScheme].  It is visual-only and never enters engine
/// state, card ownership or server actions.
class R69PlaySurfaceColors {
  const R69PlaySurfaceColors({
    required this.accent,
    required this.secondary,
    required this.surface,
    required this.onSurface,
  });

  final Color accent;
  final Color secondary;
  final Color surface;
  final Color onSurface;

  factory R69PlaySurfaceColors.of(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    return R69PlaySurfaceColors(
      accent: scheme.primary,
      secondary: scheme.secondary,
      surface: Color.lerp(
        scheme.surface,
        theme.scaffoldBackgroundColor,
        theme.brightness == Brightness.dark ? .34 : .16,
      )!,
      onSurface: scheme.onSurface,
    );
  }

  Color group(int index) {
    const legacy = <Color>[
      Color(0xFF30C9FF), Color(0xFFFFCD55), Color(0xFF60E9A9),
      Color(0xFFC5A6FF), Color(0xFFFF9AAB), Color(0xFF72DDDE),
      Color(0xFFFFB46E), Color(0xFF94B8FF),
    ];
    final themeAccent = index.isEven ? accent : secondary;
    return Color.lerp(legacy[index % legacy.length], themeAccent, .38)!;
  }
}

/// Drafts use hand positions, so the two identical cards in a double deck can
/// be selected independently. The engine validates the whole opening atomically.
class R36MeldWorkspace extends StatefulWidget {
  const R36MeldWorkspace({super.key, required this.cards, required this.ar});
  final List<String> cards;
  final bool ar;
  @override
  State<R36MeldWorkspace> createState() => _R36MeldWorkspaceState();
}

/// Only the already-public discard pile is previewed. The engine still validates
/// the selected count against the current turn when the dialog is submitted.
class R40DiscardStackPicker extends StatefulWidget {
  const R40DiscardStackPicker({super.key, required this.maxCount, required this.cards, required this.ar});
  final int maxCount;
  final List<String> cards;
  final bool ar;
  @override
  State<R40DiscardStackPicker> createState() => _R40DiscardStackPickerState();
}

class _R40DiscardStackPickerState extends State<R40DiscardStackPicker> {
  int count = 2;
  String text(String ar, String en) => widget.ar ? ar : en;
  String label(String card) => r52CardLabel(card);

  @override
  Widget build(BuildContext context) {
    final colors = R69PlaySurfaceColors.of(context);
    final all = widget.cards;
    // The newest card is at the end; tapping any exposed older card means
    // taking that card AND every newer discard above it. No hidden cards shown.
    final visibleCount = math.min(18, math.max(0, widget.maxCount));
    final beginning = math.max(0, all.length - visibleCount);
    final chosen = all.skip(math.max(0, all.length - count)).toList();
    // Lightweight tappable card faces keep the original PlayingCard preview
    // semantically separate, and Row avoids AlertDialog viewport intrinsics.
    Widget discardChoice(int index) {
      final needed = all.length - index;
      final included = needed <= count;
      return Padding(
        padding: const EdgeInsetsDirectional.only(end: 5),
        child: Semantics(
          button: true,
          selected: included,
          label: '${label(all[index])} - ${text('اسحب', 'Take')} $needed',
          child: InkWell(
            key: ValueKey('r44-discard-select-$needed'),
            onTap: () => setState(() =>
              count = math.max(2, math.min(widget.maxCount, needed))),
            borderRadius: BorderRadius.circular(9),
            child: Container(
              width: 47,
              height: 69,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: const Color(0xFFF7FBFF),
                borderRadius: BorderRadius.circular(9),
                border: Border.all(
                  color: included ? colors.accent : colors.secondary,
                  width: included ? 3 : 1,
                ),
              ),
              child: Text(
                label(all[index]),
                maxLines: 1,
                style: const TextStyle(color: Color(0xFF082C60),
                  fontWeight: FontWeight.w900, fontSize: 17),
              ),
            ),
          ),
        ),
      );
    }

    return ConstrainedBox(
      constraints: BoxConstraints(maxWidth: 420,
        maxHeight: math.min(470.0, MediaQuery.sizeOf(context).height * .64)),
      child: SingleChildScrollView(child: Column(
        mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch,
        children: <Widget>[
          Text(text('اضغط على الورقة المطلوبة من النار. ستأخذها مع جميع الأوراق التي فوقها.',
                    'Tap a discard. You will take it and every newer card above it.'),
            style: const TextStyle(fontSize: 14, height: 1.45, fontWeight: FontWeight.w800)),
          const SizedBox(height: 9),
          if (all.isNotEmpty)
            SingleChildScrollView(
              key: const ValueKey('r44-discard-tap-strip'),
              scrollDirection: Axis.horizontal,
              child: Row(mainAxisSize: MainAxisSize.min, children: <Widget>[
                for (var i = beginning; i < all.length - 1; i++)
                  discardChoice(i),
              ]),
            ),
          const SizedBox(height: 8),
          Text(text('عدد أوراق النار', 'Discard count'),
            style: const TextStyle(fontWeight: FontWeight.w800)),
          DropdownButton<int>(
            key: const ValueKey('r40-discard-count'),
            isExpanded: true,
            value: count,
            items: <DropdownMenuItem<int>>[
              for (var value = 2; value <= widget.maxCount; value++)
                DropdownMenuItem(value: value, child: Text('$value')),
            ],
            onChanged: (value) { if (value != null) setState(() => count = value); },
          ),
          const SizedBox(height: 8),
          Text(text('الأوراق التي ستحصل عليها ($count)', 'Cards you will receive ($count)'),
            style: const TextStyle(fontWeight: FontWeight.w900)),
          // A live, visible origin confirms exactly which public discard is
          // selected. The engine still owns validation and the actual pickup.
          if (chosen.isNotEmpty) Semantics(
            liveRegion: true,
            child: Text(
              key: const ValueKey('r213-discard-pickup-origin'),
              text('بداية السحب: ${label(chosen.first)} • $count أوراق',
                   'Pickup starts at ${label(chosen.first)} • $count cards'),
              style: TextStyle(color: colors.onSurface,
                fontSize: 13, fontWeight: FontWeight.w800),
            ),
          ),
          const SizedBox(height: 6),
          if (chosen.isEmpty)
            Text(text('لا توجد أوراق مكشوفة.', 'No exposed cards.'))
          else Directionality(
            textDirection: TextDirection.ltr,
            child: Wrap(spacing: 4, runSpacing: 6, children: [
              for (var i = 0; i < chosen.length; i++)
                Semantics(
                  key: ValueKey('r40-discard-preview-$i'),
                  label: label(chosen[i]),
                  child: PlayingCard(label: label(chosen[i]), width: 37, height: 53),
                ),
            ]),
          ),
          const SizedBox(height: 10),
          FilledButton.icon(
            key: const ValueKey('r40-confirm-discard-stack'),
            onPressed: () => Navigator.pop(context, count),
            icon: const Icon(Icons.layers_rounded),
            label: Text(text('اسحب $count أوراق', 'Take $count cards'),
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w900)),
          ),
        ],
      )),
    );
  }
}

class _R36MeldWorkspaceState extends State<R36MeldWorkspace> {
  final selected = <int>{};
  final groups = <List<int>>[];
  bool sortedPreview = false; // Visual-only; hand indices and server ownership stay unchanged.
  Iterable<int> previewOrder(Set<int> used) {
    final indices = <int>[for (var i = 0; i < widget.cards.length; i++) if (!used.contains(i)) i];
    if (sortedPreview) {
      indices.sort((a, b) {
        final result = widget.cards[a].compareTo(widget.cards[b]);
        return result != 0 ? result : a.compareTo(b);
      });
    }
    return indices;
  }
  String text(String ar, String en) => widget.ar ? ar : en;
  String label(String card) => r52CardLabel(card);

  // Feedback is presentation-only: hand indices, prepared groups and server
  // validation remain the sole authority for which cards can be melded.
  String selectionStatus() {
    if (groups.length >= 8) return text('وصلت إلى 8 مجموعات', '8-group limit reached');
    if (selected.length < 3) return text('اختر 3 أوراق على الأقل', 'Choose at least 3 cards');
    if (selected.length > 13) return text('الحد الأقصى 13 ورقة', 'Maximum 13 cards');
    return text('جاهزة للحفظ', 'Ready to save');
  }

  String meldSubmitLabel() {
    final count = groups.length;
    if (count == 0) return text('نزّل المجموعات', 'Meld groups');
    if (count == 1) return text('نزّل مجموعة واحدة', 'Meld 1 group');
    if (count == 2) return text('نزّل مجموعتين', 'Meld 2 groups');
    return text('نزّل $count مجموعات', 'Meld $count groups');
  }

  void moveGroup(int from, int by) {
    final to = from + by;
    if (to < 0 || to >= groups.length) return;
    setState(() => groups.insert(to, groups.removeAt(from)));
  }

  @override
  Widget build(BuildContext context) {
    final colors = R69PlaySurfaceColors.of(context);
    final used = groups.expand((group) => group).toSet();
    return AlertDialog(
      insetPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 18),
      title: Text(text('مجموعات النزول', 'Meld preparation'),
        style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900)),
      content: SizedBox(
        width: 560,
        child: ConstrainedBox(
          constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(context).height * .66),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                Text(text('اختر 3 أوراق أو أكثر ثم ضعها في مستطيل مجموعة. يمكنك تكوين مجموعات متعددة وإلغاء أي مجموعة قبل النزول.',
                          'Tap 3 or more cards, save them as a colored group, and edit each group before submitting.'),
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, height: 1.4)),
                const SizedBox(height: 8),
                Align(
                  alignment: AlignmentDirectional.centerStart,
                  child: TextButton.icon(
                    key: const ValueKey('r64-sort-meld-cards'),
                    onPressed: () => setState(() => sortedPreview = !sortedPreview),
                    icon: Icon(sortedPreview ? Icons.reorder_rounded : Icons.sort_rounded),
                    label: Text(sortedPreview
                      ? text('الترتيب الأصلي', 'Original hand order')
                      : text('رتّب الأوراق حسب النوع والقيمة', 'Sort by suit and value'),
                      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w900)),
                  ),
                ),
                Wrap(spacing: 6, runSpacing: 7, children: [
                  for (final i in previewOrder(used))
                    Semantics(
                      selected: selected.contains(i),
                      button: true,
                      label: label(widget.cards[i]),
                      child: InkWell(
                        key: ValueKey('r36-meld-card-$i'),
                        onTap: () => setState(() =>
                          selected.contains(i) ? selected.remove(i) : selected.add(i)),
                        borderRadius: BorderRadius.circular(9),
                        child: Container(
                          key: ValueKey('r69-meld-card-surface-$i'),
                          padding: const EdgeInsets.all(4),
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(9),
                            color: selected.contains(i)
                                ? colors.accent.withValues(alpha: .22)
                                : colors.surface.withValues(alpha: .72),
                            border: Border.all(
                              color: selected.contains(i)
                                  ? colors.accent : colors.secondary.withValues(alpha: .42),
                              width: selected.contains(i) ? 2 : 1,
                            ),
                          ),
                          child: PlayingCard(
                            label: label(widget.cards[i]), width: 39, height: 56),
                        ),
                      ),
                    ),
                ]),
                const SizedBox(height: 5),
                Wrap(
                  crossAxisAlignment: WrapCrossAlignment.center,
                  spacing: 8,
                  runSpacing: 0,
                  children: <Widget>[
                    Semantics(
                      liveRegion: true,
                      child: Text(
                        key: const ValueKey('r214-meld-selection-status'),
                        '${text('المحدد', 'Selected')}: ${selected.length} • ${selectionStatus()}',
                        style: TextStyle(color: colors.onSurface,
                          fontSize: 13, fontWeight: FontWeight.w800),
                      ),
                    ),
                    TextButton.icon(
                      key: const ValueKey('r214-clear-meld-selection'),
                      onPressed: selected.isEmpty ? null
                          : () => setState(() => selected.clear()),
                      icon: const Icon(Icons.clear_rounded, size: 18),
                      label: Text(text('مسح التحديد', 'Clear selection')),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                FilledButton.tonalIcon(
                  key: const ValueKey('r36-add-meld-group'),
                  onPressed: selected.length < 3 || selected.length > 13 || groups.length >= 8
                      ? null : () => setState(() {
                          groups.add(selected.toList()..sort());
                          selected.clear();
                        }),
                  icon: const Icon(Icons.add_box_rounded),
                  label: Text(text('ضع ${selected.length} أوراق في مجموعة', 'Save ${selected.length} as a group'),
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w900)),
                ),
                const SizedBox(height: 10),
                if (groups.isEmpty) Text(
                  text('ستظهر مجموعاتك هنا بألوان مختلفة.', 'Your prepared groups will appear here with different colors.'),
                  style: TextStyle(color: colors.onSurface.withValues(alpha: .72))),
                for (var i=0; i<groups.length; i++) Padding(
                  padding: const EdgeInsets.only(bottom: 9),
                  child: Container(
                    key: ValueKey('r44-meld-group-$i'),
                    padding: const EdgeInsets.all(9),
                    decoration: BoxDecoration(
                      color: colors.group(i).withValues(alpha: .16),
                      borderRadius: BorderRadius.circular(13),
                      border: Border.all(
                        color: colors.group(i), width: 2),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: <Widget>[
                        Row(children: <Widget>[
                          Expanded(child: Text(
                            text('المجموعة ${i + 1} • ${groups[i].length} أوراق',
                                 'Group ${i + 1} • ${groups[i].length} cards'),
                            style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 14))),
                          IconButton(
                            tooltip: text('ارفع المجموعة','Move up'),
                            onPressed: i == 0 ? null : () => moveGroup(i, -1),
                            icon: const Icon(Icons.arrow_upward_rounded, size: 20)),
                          IconButton(
                            tooltip: text('أنزل المجموعة','Move down'),
                            onPressed: i == groups.length - 1 ? null : () => moveGroup(i, 1),
                            icon: const Icon(Icons.arrow_downward_rounded, size: 20)),
                          IconButton(
                            tooltip: text('إرجاع الأوراق لليد','Return cards to hand'),
                            onPressed: () => setState(() => groups.removeAt(i)),
                            icon: const Icon(Icons.undo_rounded, size: 22)),
                        ]),
                        Directionality(
                          textDirection: TextDirection.ltr,
                          child: Wrap(spacing: 5, runSpacing: 5, children: [
                            for (final index in groups[i])
                              PlayingCard(label: label(widget.cards[index]),
                                width: 36, height: 51),
                          ]),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
      actions: <Widget>[
        TextButton(onPressed: () => Navigator.pop(context),
          child: Text(text('إلغاء','Cancel'))),
        FilledButton.icon(
          key: const ValueKey('r36-submit-meld-groups'),
          onPressed: groups.isEmpty ? null : () => Navigator.pop(context, <List<String>>[
            for (final group in groups) <String>[
              for (final index in group) widget.cards[index],
            ],
          ]),
          icon: const Icon(Icons.check_circle_rounded),
          label: Text(meldSubmitLabel()),
        ),
      ],
    );
  }
}

/// A private draft on the table. Each copy of a repeated card has its own key.
typedef _RackCard = (String, int);

class _TableGroupRack extends StatefulWidget {
  const _TableGroupRack({super.key, required this.cards, required this.ar,
    required this.busy, required this.canMeld, required this.buildHand,
    required this.onMeld, required this.onPlaced});
  final List<String> cards;
  final bool ar, busy, canMeld;
  final Widget Function(ValueChanged<int>, int?) buildHand;
  final ValueChanged<List<List<String>>> onMeld;
  final VoidCallback onPlaced;

  @override
  State<_TableGroupRack> createState() => _TableGroupRackState();
}

class _TableGroupRackState extends State<_TableGroupRack> {
  final slots = List.generate(8, (_) => <_RackCard>[]);
  _RackCard? picked;

  List<_RackCard> get copies {
    final seen = <String, int>{};
    return [for (final card in widget.cards)
      (card, seen.update(card, (n) => n + 1, ifAbsent: () => 1))];
  }

  @override
  void didUpdateWidget(_TableGroupRack oldWidget) {
    super.didUpdateWidget(oldWidget);
    final owned = copies.toSet();
    for (final slot in slots) {
      slot.removeWhere((card) => !owned.contains(card));
    }
    if (!owned.contains(picked)) picked = null;
  }

  void place(_RackCard card, int target) {
    if (widget.busy || !copies.contains(card) || slots[target].length >= 13) return;
    setState(() {
      for (final slot in slots) {
        slot.remove(card);
      }
      slots[target].add(card);
      picked = null;
    });
    widget.onPlaced();
  }

  @override
  Widget build(BuildContext context) {
    final cards = copies;
    final groups = slots.where((s) => s.isNotEmpty).toList();
    final count = (slots.lastIndexWhere((s) => s.isNotEmpty) + 2).clamp(3, 8);
    final ar = widget.ar;
    final index = picked == null ? -1 : cards.indexOf(picked!);
    final ready = widget.canMeld && !widget.busy && groups.isNotEmpty &&
        groups.every((group) => group.length >= 3);
    return Column(children: [
      widget.buildHand((i) => setState(() => picked = cards[i] == picked ? null : cards[i]),
          index < 0 ? null : index),
      Container(
        margin: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        padding: const EdgeInsets.all(8),
        constraints: const BoxConstraints(maxWidth: 860),
        decoration: BoxDecoration(color: const Color(0xff102e50), borderRadius: BorderRadius.circular(12)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Wrap(alignment: WrapAlignment.spaceBetween, crossAxisAlignment: WrapCrossAlignment.center, children: [
            Text(ar ? 'مجموعاتي' : 'My groups', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
            TextButton(onPressed: ready ? () => widget.onMeld([
              for (final group in groups) [for (final card in group) card.$1],
            ]) : null, style: TextButton.styleFrom(foregroundColor: Colors.amberAccent,
              disabledForegroundColor: Colors.white60), child: Text(ar ? 'نزّل المجموعات' : 'Meld groups')),
          ]),
          Text(ar ? 'اختر ورقة ثم خانة، أو اسحبها إليها.' : 'Pick a card and a slot, or drag it there.',
            style: const TextStyle(color: Colors.white, fontSize: 12)),
          const SizedBox(height: 5),
          LayoutBuilder(builder: (context, box) {
            final columns = box.maxWidth < 470 ? 2 : 3;
            final width = (box.maxWidth - 6 * (columns - 1)) / columns;
            return Wrap(spacing: 6, runSpacing: 6, children: [
              for (int i = 0; i < count; i++)
                SizedBox(width: width, child: DragTarget<int>(
                  onWillAcceptWithDetails: (d) => !widget.busy && d.data >= 0 && d.data < cards.length && slots[i].length < 13,
                  onAcceptWithDetails: (d) => place(cards[d.data], i),
                  builder: (context, hovering, _) => Material(
                    color: hovering.isEmpty ? const Color(0xff1b4268) : const Color(0xff326491),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8),
                      side: BorderSide(color: hovering.isEmpty ? const Color(0xff6796bc) : Colors.amber)),
                    child: InkWell(
                      key: ValueKey('table-group-$i'),
                      onTap: picked == null || widget.busy ? null : () => place(picked!, i),
                      child: Container(constraints: const BoxConstraints(minHeight: 45),
                        padding: const EdgeInsets.all(5),
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text(ar ? 'مجموعة ${i + 1}' : 'Group ${i + 1}',
                            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
                          if (slots[i].isNotEmpty)
                            Wrap(spacing: 3, runSpacing: 3, children: [
                              for (final card in slots[i])
                                LongPressDraggable<int>(data: cards.indexOf(card),
                                  maxSimultaneousDrags: widget.busy ? 0 : 1,
                                  feedback: Material(child: Text(r52CardLabel(card.$1))),
                                  child: ActionChip(
                                    visualDensity: VisualDensity.compact,
                                    tooltip: ar ? 'إخراج الورقة من المجموعة' : 'Remove card from group',
                                    label: Text(r52CardLabel(card.$1)),
                                    onPressed: widget.busy ? null : () => setState(() => slots[i].remove(card)),
                                  )),
                            ]),
                        ])),
                    ),
                  ),
                )),
            ]);
          }),
        ]),
      ),
    ]);
  }
}
