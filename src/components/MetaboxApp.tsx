import React, { useState } from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useForm } from "@tanstack/react-form";
import { DynamicFieldRenderer } from "./DynamicFieldRenderer";
import { Tabs, TabsList, TabsTrigger, TabsContent } from "./ui/Tabs";
import { Button } from "./ui/Button";
import { useAPI } from "../hooks/useAPI";

interface DynamicField {
  id: string;
  type: string;
  title: string;
  label?: string;
  description?: string;
  parent: string;
  value: any;
  required?: boolean;
  options?: Record<string, string>;
  min?: number;
  max?: number;
  step?: number;
  rows?: number;
  placeholder?: string;
  multiple?: boolean;
  media_type?: string;
  validation?: Record<string, any> | null;
  meta_field?: boolean;
  [key: string]: any;
}

interface MetaboxAppProps {
  sectionId: string;
  context?: "post" | "comment" | "term";
  objectId?: number;
}

interface Section {
  id: string;
  title: string;
  description?: string;
  type: string;
  [key: string]: any;
}

interface Component {
  id: string;
  title: string;
  type: string;
  parent: string;
  order?: number;
  [key: string]: any;
}

interface MetaboxStructure {
  section: Section;
  components: Component[];
  fields: Record<string, DynamicField>;
}

/**
 * Accordion Pane Component
 * Separate component to handle individual accordion panes with their own state
 */
const AccordionPane: React.FC<{
  pane: Component;
  getFieldsByParent: (parentId: string) => DynamicField[];
  form: any;
}> = ({ pane, getFieldsByParent, form }) => {
  const [isOpen, setIsOpen] = useState(false);

  return (
    <div className="border rounded">
      <button
        type="button"
        onClick={() => setIsOpen(!isOpen)}
        className="w-full px-4 py-3 text-left font-medium bg-gray-50 hover:bg-gray-100 flex items-center justify-between"
      >
        <span>{pane.title}</span>
        <span>{isOpen ? "−" : "+"}</span>
      </button>
      {isOpen && (
        <div className="p-4 space-y-4">
          {getFieldsByParent(pane.id).map((field) => (
            <DynamicFieldRenderer key={field.id} field={field} formApi={form} />
          ))}
        </div>
      )}
    </div>
  );
};

/**
 * Universal Metabox App Component
 *
 * Renders any registered section/component/field structure from PHP Registry.
 * Can be used for post meta, comment meta, or term meta.
 */
export const MetaboxApp: React.FC<MetaboxAppProps> = ({ sectionId, context = "post", objectId = 0 }) => {
  const { get, post } = useAPI();
  const queryClient = useQueryClient();
  const [saveStatus, setSaveStatus] = useState<string>("");

  // Fetch metabox structure
  const { data: structureData, isLoading } = useQuery<MetaboxStructure>({
    queryKey: ["metabox-structure", sectionId, context, objectId],
    queryFn: () =>
      get(`/metabox/structure`, {
        section_id: sectionId,
        context,
        object_id: objectId,
      }),
  });

  // Save mutation
  const saveMutation = useMutation({
    mutationFn: (values: Record<string, any>) =>
      post(`/metabox/save`, {
        section_id: sectionId,
        context,
        object_id: objectId,
        fields: values,
      }),
    onSuccess: (response) => {
      setSaveStatus(response.message || `Saved ${response.saved_count} field(s) successfully`);
      queryClient.invalidateQueries({
        queryKey: ["metabox-structure", sectionId, context, objectId],
      });
      setTimeout(() => setSaveStatus(""), 3000);
    },
    onError: (error: any) => {
      setSaveStatus(`Error: ${error.message || "Failed to save fields"}`);
      setTimeout(() => setSaveStatus(""), 5000);
    },
  });

  // Initialize form with field values
  const form = useForm({
    defaultValues: structureData?.fields
      ? Object.fromEntries(Object.entries(structureData.fields).map(([id, field]) => [id, field.value || ""]))
      : {},
    onSubmit: async ({ value }) => {
      saveMutation.mutate(value);
    },
  });

  if (isLoading) {
    return (
      <div className="p-6">
        <div className="animate-pulse">
          <div className="h-8 bg-gray-200 rounded w-1/4 mb-4"></div>
          <div className="h-4 bg-gray-200 rounded w-1/2 mb-8"></div>
          <div className="space-y-4">
            <div className="h-10 bg-gray-200 rounded"></div>
            <div className="h-10 bg-gray-200 rounded"></div>
            <div className="h-10 bg-gray-200 rounded"></div>
          </div>
        </div>
      </div>
    );
  }

  if (!structureData) {
    return (
      <div className="p-6">
        <div className="bg-yellow-50 border border-yellow-200 rounded p-4">
          <p className="text-yellow-800">
            No metabox structure found for section: <code>{sectionId}</code>
          </p>
          <p className="text-sm text-yellow-600 mt-2">
            Make sure the section is registered in PHP and context is set to <code>{context}</code>.
          </p>
        </div>
      </div>
    );
  }

  const { section, components, fields } = structureData;

  // Helper: Get fields by parent ID
  const getFieldsByParent = (parentId: string): DynamicField[] => {
    return Object.values(fields).filter((field) => field.parent === parentId);
  };

  // Helper: Get components by parent ID and type
  const getComponentsByParent = (parentId: string, type?: string): Component[] => {
    return components
      .filter((comp) => comp.parent === parentId)
      .filter((comp) => !type || comp.type === type)
      .sort((a, b) => (a.order || 0) - (b.order || 0));
  };

  // Render component based on type
  const renderComponent = (component: Component) => {
    switch (component.type) {
      case "tabs":
        return renderTabsComponent(component);
      case "accordion":
        return renderAccordionComponent(component);
      case "row":
        return renderRowComponent(component);
      default:
        return (
          <div key={component.id} className="mb-4">
            <h3 className="text-lg font-medium mb-2">{component.title}</h3>
            {component.description && <p className="text-sm text-gray-600 mb-4">{component.description}</p>}
            <div className="space-y-4">
              {getFieldsByParent(component.id).map((field) => (
                <DynamicFieldRenderer key={field.id} field={field} formApi={form} />
              ))}
            </div>
          </div>
        );
    }
  };

  // Render tabs component
  const renderTabsComponent = (tabsComp: Component) => {
    const tabs = getComponentsByParent(tabsComp.id, "tab");

    return (
      <Tabs key={tabsComp.id} defaultValue={tabs[0]?.id || ""} className="mb-6">
        <TabsList>
          {tabs.map((tab) => (
            <TabsTrigger key={tab.id} value={tab.id}>
              {tab.title}
            </TabsTrigger>
          ))}
        </TabsList>

        {tabs.map((tab) => (
          <TabsContent key={tab.id} value={tab.id} className="space-y-4 mt-4">
            {/* Render nested components within tab */}
            {getComponentsByParent(tab.id).map((nestedComp) => renderComponent(nestedComp))}

            {/* Render direct fields of tab */}
            {getFieldsByParent(tab.id).map((field) => (
              <DynamicFieldRenderer key={field.id} field={field} formApi={form} />
            ))}
          </TabsContent>
        ))}
      </Tabs>
    );
  };

  // Render accordion component
  const renderAccordionComponent = (accordionComp: Component) => {
    const panes = getComponentsByParent(accordionComp.id, "pane");

    return (
      <div key={accordionComp.id} className="space-y-2 mb-6">
        {panes.map((pane) => (
          <AccordionPane key={pane.id} pane={pane} getFieldsByParent={getFieldsByParent} form={form} />
        ))}
      </div>
    );
  };

  // Render row component (columns)
  const renderRowComponent = (rowComp: Component) => {
    const columns = getComponentsByParent(rowComp.id, "column");

    return (
      <div
        key={rowComp.id}
        className="grid gap-4 mb-6"
        style={{
          gridTemplateColumns: columns.map((col) => col.width || "1fr").join(" "),
        }}
      >
        {columns.map((column) => (
          <div key={column.id} className="space-y-4">
            {getFieldsByParent(column.id).map((field) => (
              <DynamicFieldRenderer key={field.id} field={field} formApi={form} />
            ))}
          </div>
        ))}
      </div>
    );
  };

  return (
    <div className="bg-white rounded-lg shadow-sm p-6">
      {/* Section Header */}
      <div className="mb-6">
        <h2 className="text-2xl font-bold text-gray-900">{section.title}</h2>
        {section.description && <p className="text-gray-600 mt-2">{section.description}</p>}
      </div>

      {/* Form */}
      <form
        onSubmit={(e) => {
          e.preventDefault();
          form.handleSubmit();
        }}
      >
        {/* Render top-level components */}
        {getComponentsByParent(section.id).map((component) => renderComponent(component))}

        {/* Render direct fields of section (if any) */}
        {getFieldsByParent(section.id).length > 0 && (
          <div className="space-y-4 mb-6">
            {getFieldsByParent(section.id).map((field) => (
              <DynamicFieldRenderer key={field.id} field={field} formApi={form} />
            ))}
          </div>
        )}

        {/* Save Button */}
        <div className="flex items-center gap-4 pt-4 border-t">
          <Button type="submit" disabled={saveMutation.isPending} className="px-6">
            {saveMutation.isPending ? "Saving..." : "Save Changes"}
          </Button>

          {saveStatus && (
            <span className={`text-sm ${saveStatus.startsWith("Error") ? "text-red-600" : "text-green-600"}`}>{saveStatus}</span>
          )}
        </div>
      </form>
    </div>
  );
};
