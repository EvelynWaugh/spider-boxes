import React, { useState, useCallback } from "react";
import { useQuery, useMutation } from "@tanstack/react-query";
import { useForm } from "@tanstack/react-form";
import { useAPI } from "@/hooks/useAPI";
import { Button } from "@/components/ui/Button";
import { DynamicFieldRenderer, type DynamicField } from "./DynamicFieldRenderer";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/Tabs";

interface ExampleMetaboxAppProps {
  postId?: number;
}

interface TabConfig {
  id: string;
  label: string;
  icon?: string;
}

interface ExampleStructure {
  section: {
    title: string;
    description: string;
  };
  tabs: {
    tabs: TabConfig[];
  };
  fields: Record<string, DynamicField>;
  components: Record<string, any>;
}

export const ExampleMetaboxApp: React.FC<ExampleMetaboxAppProps> = () => {
  const { get } = useAPI();
  const [activeTab, setActiveTab] = useState("general");

  // Fetch example metabox structure
  const { data: structureData, isLoading: isLoadingStructure } = useQuery({
    queryKey: ["example-metabox-structure"],
    queryFn: () => get("/example-metabox/structure"),
  });

  const structure: ExampleStructure | undefined = structureData?.structure;
  const fields = structure?.fields || {};
  const tabs = structure?.tabs?.tabs || [];
  const section = structure?.section;

  // Initialize form
  const form = useForm({
    defaultValues: {} as Record<string, any>,
    onSubmit: async ({ value }) => {
      handleSave(value);
    },
  });

  // Save mutation (you can implement actual save logic)
  const saveMutation = useMutation({
    mutationFn: (data: Record<string, any>) => {
      console.log("Saving example metabox data:", data);
      // Implement your save logic here
      return Promise.resolve({ success: true });
    },
    onSuccess: () => {
      console.log("Example metabox saved successfully");
    },
  });

  const handleSave = useCallback(
    (formValues: Record<string, any>) => {
      saveMutation.mutate(formValues);
    },
    [saveMutation],
  );

  // Group fields by parent (tab/pane)
  const getFieldsByParent = (parentId: string): DynamicField[] => {
    return Object.values(fields).filter((field) => field.parent === parentId);
  };

  if (isLoadingStructure) {
    return (
      <div className="p-8 text-center">
        <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto"></div>
        <p className="mt-4 text-gray-600">Loading example metabox...</p>
      </div>
    );
  }

  if (!structure) {
    return (
      <div className="p-8 text-center">
        <p className="text-gray-600">No example metabox structure available.</p>
        <p className="text-sm text-gray-500 mt-2">Make sure the "Enable Example Metabox" setting is turned on in Spider Boxes settings.</p>
      </div>
    );
  }

  return (
    <div className="spider-boxes-example-metabox bg-white rounded-lg shadow-sm border border-gray-200">
      {/* Header */}
      {section && (
        <div className="border-b border-gray-200 p-6">
          <h2 className="text-2xl font-semibold text-gray-900">{section.title}</h2>
          {section.description && <p className="mt-2 text-sm text-gray-600">{section.description}</p>}
        </div>
      )}

      {/* Tabs */}
      <div className="p-6">
        <form
          onSubmit={(e) => {
            e.preventDefault();
            e.stopPropagation();
            form.handleSubmit();
          }}
        >
          <Tabs value={activeTab} onValueChange={setActiveTab}>
            <TabsList className="mb-6">
              {tabs.map((tab) => (
                <TabsTrigger key={tab.id} value={tab.id} className="flex items-center gap-2">
                  {tab.icon && <span className={`dashicons ${tab.icon}`}></span>}
                  {tab.label}
                </TabsTrigger>
              ))}
            </TabsList>

            {/* General Tab */}
            <TabsContent value="general" className="space-y-6">
              <div className="grid grid-cols-1 gap-6">
                {getFieldsByParent("general_tab").map((field) => (
                  <DynamicFieldRenderer
                    key={field.id}
                    field={field}
                    formApi={form}
                    validationRules={{
                      required: field.required,
                      ...field.validation,
                    }}
                  />
                ))}
              </div>
            </TabsContent>

            {/* SEO Tab */}
            <TabsContent value="seo" className="space-y-6">
              {/* Two-column layout for meta title and description */}
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {getFieldsByParent("seo_col_1").map((field) => (
                  <DynamicFieldRenderer
                    key={field.id}
                    field={field}
                    formApi={form}
                    validationRules={{
                      required: field.required,
                      ...field.validation,
                    }}
                  />
                ))}
                {getFieldsByParent("seo_col_2").map((field) => (
                  <DynamicFieldRenderer
                    key={field.id}
                    field={field}
                    formApi={form}
                    validationRules={{
                      required: field.required,
                      ...field.validation,
                    }}
                  />
                ))}
              </div>

              {/* Full-width fields */}
              <div className="space-y-6">
                {getFieldsByParent("seo_tab").map((field) => (
                  <DynamicFieldRenderer
                    key={field.id}
                    field={field}
                    formApi={form}
                    validationRules={{
                      required: field.required,
                      ...field.validation,
                    }}
                  />
                ))}
              </div>
            </TabsContent>

            {/* Advanced Tab */}
            <TabsContent value="advanced" className="space-y-6">
              {/* Visibility Settings */}
              <div className="border border-gray-200 rounded-lg">
                <div className="bg-gray-50 px-4 py-3 border-b border-gray-200">
                  <h3 className="text-lg font-medium text-gray-900">Visibility Settings</h3>
                </div>
                <div className="p-4 space-y-6">
                  {getFieldsByParent("visibility_pane").map((field) => (
                    <DynamicFieldRenderer
                      key={field.id}
                      field={field}
                      formApi={form}
                      validationRules={{
                        required: field.required,
                        ...field.validation,
                      }}
                    />
                  ))}
                </div>
              </div>

              {/* Layout Settings */}
              <div className="border border-gray-200 rounded-lg">
                <div className="bg-gray-50 px-4 py-3 border-b border-gray-200">
                  <h3 className="text-lg font-medium text-gray-900">Layout Settings</h3>
                </div>
                <div className="p-4 space-y-6">
                  {getFieldsByParent("layout_pane").map((field) => (
                    <DynamicFieldRenderer
                      key={field.id}
                      field={field}
                      formApi={form}
                      validationRules={{
                        required: field.required,
                        ...field.validation,
                      }}
                    />
                  ))}
                </div>
              </div>
            </TabsContent>
          </Tabs>

          {/* Save Button */}
          <div className="mt-8 pt-6 border-t border-gray-200 flex justify-end">
            <form.Subscribe
              selector={(state) => [state.canSubmit, state.isSubmitting]}
              children={([canSubmit, isSubmitting]) => (
                <Button
                  type="submit"
                  variant="primary"
                  disabled={!canSubmit || isSubmitting || saveMutation.isPending}
                  className="flex items-center gap-2"
                >
                  {saveMutation.isPending ? (
                    <>
                      <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
                      <span>Saving...</span>
                    </>
                  ) : (
                    <span>Save Changes</span>
                  )}
                </Button>
              )}
            />
          </div>
        </form>
      </div>
    </div>
  );
};
