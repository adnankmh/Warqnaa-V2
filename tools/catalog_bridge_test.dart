import 'dart:io';
import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter/material.dart';
import 'package:warqna_mobile/main.dart';
import 'package:warqna_mobile/services/api_client.dart';

class ResponseApi extends WarqnaApiClient {
  @override
  Future<Map<String,dynamic>> bootstrap() async {
    final file = File(Platform.environment['BLUE_FIXTURE']!);
    return jsonDecode(await file.readAsString()) as Map<String,dynamic>;
  }
}

void main() {
  final controller = AppController(api: ResponseApi())..authToken='local-test'..serverConnected=true;
  setUpAll(() async {
    expect(await controller.refreshPlayerCatalog(),isTrue);
    expect(controller.visibleGames.length,12);
  });
  for (final lang in ['ar','en']) {
    testWidgets('Laravel editor to Flutter rules in $lang', (tester) async {
      controller.localeCode=lang;
      final title = lang == 'ar' ? 'هاند الأبطال' : 'Champions Hand';
      final note = lang == 'ar' ? 'رتّب أوراقك في مجموعات قبل النزول.' : 'Arrange your cards in groups before melding.';
      expect(controller.gameName('hand'), title);
      expect(controller.ruleNote('hand',lang),note);
      await tester.pumpWidget(MaterialApp(home: Builder(builder:(context)=> Scaffold(
        body:TextButton(onPressed:()=>showRules(context,lang,'hand',controller:controller),child: const Text('Open'))))));
      await tester.tap(find.text('Open'));
      await tester.pumpAndSettle();
      expect(find.textContaining(title),findsOneWidget);
      expect(find.text(note),findsOneWidget);
      expect(tester.takeException(),isNull);
    });
  }
}
